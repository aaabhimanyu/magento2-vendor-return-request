<?php
/**
 * Vendor Return Request Module
 *
 * @author    Abhimanyu Kumar Gupta <abhimanyukumargupta@gmail.com>
 * @link      https://www.linkedin.com/in/aaabhimanyu/
 */
namespace Vendor\ReturnRequest\Controller\Adminhtml\Request;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Vendor\ReturnRequest\Model\RequestFactory;
use Vendor\ReturnRequest\Service\RequestService;
use Vendor\ReturnRequest\Model\Source\Status;
use Vendor\ReturnRequest\Api\RefundProcessorInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Inline edit controller for return requests
 */
class InlineEdit extends Action
{
    /**
     * Authorization level
     */
    const ADMIN_RESOURCE = 'Vendor_ReturnRequest::returnrequest';

    /**
     * @var JsonFactory
     */
    private $jsonFactory;

    /**
     * @var RequestFactory
     */
    private $requestFactory;

    /**
     * @var RequestService
     */
    private $requestService;

    /**
     * @var RefundProcessorInterface
     */
    private $refundProcessor;

    /**
     * @param Context $context
     * @param JsonFactory $jsonFactory
     * @param RequestFactory $requestFactory
     * @param RequestService $requestService
     * @param RefundProcessorInterface $refundProcessor
     */
    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        RequestFactory $requestFactory,
        RequestService $requestService,
        RefundProcessorInterface $refundProcessor
    ) {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->requestFactory = $requestFactory;
        $this->requestService = $requestService;
        $this->refundProcessor = $refundProcessor;
    }

    /**
     * Execute action based on request and return result
     *
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        /** @var \Magento\Framework\Controller\Result\Json $resultJson */
        $resultJson = $this->jsonFactory->create();
        $error = false;
        $messages = [];
        $successMessages = [];
        $noticeMessages = [];

        if ($this->getRequest()->getParam('isAjax')) {
            $postItems = $this->getRequest()->getParam('items', []);

            if (empty($postItems)) {
                $messages[] = __('Please correct the data sent.');
                $error = true;
            } else {
                foreach (array_keys($postItems) as $requestId) {
                    try {
                        /** @var \Vendor\ReturnRequest\Model\Request $request */
                        $request = $this->requestFactory->create()->load($requestId);

                        if (!$request->getId() || !$request->getData(RequestService::RETURN_ID)) {
                            $noticeMessages[] = __('Request with ID %1 not found or invalid.', $requestId);
                            continue;
                        }

                        $currentStatus = $request->getData(RequestService::STATUS);
                        $newStatus = $postItems[$requestId]['status'] ?? null;

                        // Process only if current status is New and changing to Approved/Rejected
                        if ($currentStatus === Status::STATUS_NEW
                            && in_array($newStatus, [Status::STATUS_APPROVED, Status::STATUS_REJECTED])
                        ) {
                            $this->processStatusChange($request, $newStatus, $requestId, $successMessages);
                        } else {
                            $this->handleInvalidStatusChange(
                                $requestId,
                                $currentStatus,
                                $newStatus,
                                $noticeMessages
                            );
                        }
                    } catch (LocalizedException $e) {
                        $messages[] = __('Error updating request #%1: %2', $requestId, $e->getMessage());
                        $error = true;
                    } catch (\Exception $e) {
                        $messages[] = __('A system error occurred while processing request #%1', $requestId);
                        $error = true;
                    }
                }
            }
        }

        $this->addMessagesToSession($successMessages, $noticeMessages, $messages);

        return $resultJson->setData([
            'messages' => array_merge($successMessages, $noticeMessages, $messages),
            'error' => $error
        ]);
    }

    /**
     * Process status change for valid requests
     *
     * @param mixed $request
     * @param string $newStatus
     * @param int $requestId
     * @param array $successMessages
     * @return void
     * @throws LocalizedException
     */
    private function processStatusChange($request, $newStatus, $requestId, &$successMessages): void
    {
        $this->requestService->updateStatus(
            $request->getData(RequestService::RETURN_ID),
            $newStatus
        );

        if ($newStatus === Status::STATUS_APPROVED) {
            $orderIncrementId = $request->getData(RequestService::ORDER_ID);
            $comment = __('Refund processed as return request was approved via inline edit.');
            $this->refundProcessor->processRefundForReturn(
                $orderIncrementId,
                [],
                null,
                $comment
            );
            $successMessages[] = __('Request #%1 was approved and refund processed.', $requestId);
        } else {
            $successMessages[] = __('Request #%1 was rejected.', $requestId);
        }
    }

    /**
     * Handle invalid status change attempts
     *
     * @param int $requestId
     * @param string $currentStatus
     * @param string|null $newStatus
     * @param array $noticeMessages
     * @return void
     */
    private function handleInvalidStatusChange(
        $requestId,
        $currentStatus,
        $newStatus,
        &$noticeMessages
    ): void {
        if ($currentStatus !== Status::STATUS_NEW) {
            $noticeMessages[] = __(
                'Request #%1 not updated - only "New" requests can be modified.',
                $requestId
            );
        } elseif (!in_array($newStatus, [Status::STATUS_APPROVED, Status::STATUS_REJECTED])) {
            $noticeMessages[] = __(
                'Request #%1 - only status changes to Approved/Rejected allowed.',
                $requestId
            );
        }
    }

    /**
     * Add messages to session with proper duration
     *
     * @param array $successMessages
     * @param array $noticeMessages
     * @param array $errorMessages
     * @return void
     */
    private function addMessagesToSession(array $successMessages, array $noticeMessages, array $errorMessages): void
    {
        $messageDuration = 5000; // 5 seconds in milliseconds

        foreach ($successMessages as $message) {
            $this->messageManager->addSuccessMessage(
                $message,
                null,
                $messageDuration
            );
        }

        foreach ($noticeMessages as $message) {
            $this->messageManager->addNoticeMessage(
                $message,
                null,
                $messageDuration
            );
        }

        foreach ($errorMessages as $message) {
            $this->messageManager->addErrorMessage(
                $message,
                null,
                $messageDuration
            );
        }
    }

    /**
     * Check admin permissions for this controller
     *
     * @return bool
     */
    protected function _isAllowed()
    {
        return $this->_authorization->isAllowed(self::ADMIN_RESOURCE);
    }
}
