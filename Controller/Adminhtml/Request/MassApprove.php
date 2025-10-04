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
use Magento\Ui\Component\MassAction\Filter;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Exception\LocalizedException;
use Vendor\ReturnRequest\Model\ResourceModel\Request\CollectionFactory as ReturnRequestCollection;
use Vendor\ReturnRequest\Model\Source\Status;
use Vendor\ReturnRequest\Service\RequestService;
use Vendor\ReturnRequest\Api\RefundProcessorInterface;


/**
 * Class MassApprove
 * Handles bulk approval of return requests from the admin grid.
 */
class MassApprove extends Action
{
    const ADMIN_RESOURCE = 'Vendor_ReturnRequest::returnrequest';

    /**
     * @var Filter
     */
    protected $filter;
     /**
     * @var Context
     */
    protected $context;
     /**
     * @var RequestService
     */
    protected $requestService;
    /**
     * @var ReturnRequestCollection
     */
    protected $collectionFactory;
    /**
     * @var RefundProcessorInterface
     */
    protected $refundProcessor;

    /**
     * MassApprove constructor.
     * @param Context $context
     * @param Filter $filter
     * @param ReturnRequestCollection $collectionFactory
     * @param RequestService $requestService
     * @param RefundProcessorInterface $refundProcessor
     */
    public function __construct(
        Context $context,
        Filter $filter,
        ReturnRequestCollection $collectionFactory,
        RequestService $requestService,
        RefundProcessorInterface $refundProcessor
    ) {
        parent::__construct($context);
        $this->filter = $filter;
        $this->requestService = $requestService;
        $this->collectionFactory = $collectionFactory;
        $this->refundProcessor = $refundProcessor;
    }

    /**
     * Execute method to approve selected return requests.
     *
     * @return Redirect
     */
    public function execute()
    {
        try {
            $collection = $this->filter->getCollection($this->collectionFactory->create());
            $updated = 0;
            foreach ($collection as $item) {
                if (!empty($item) && !empty($item->getData(RequestService::RETURN_ID))) {
                    $status = $item->getData(RequestService::STATUS);
                    if($status === Status::STATUS_NEW) {
                        $id = $item->getData(RequestService::RETURN_ID);
                        //Status update on db
                        $this->requestService->updateStatus($id, Status::STATUS_APPROVED);
                        //CreditMemo Generate
                        $orderIncrementId = $item->getData(RequestService::ORDER_ID);
                        $comment = 'Refund has been processed as the return request was approved by the administrator.';
                        $this->refundProcessor->processRefundForReturn($orderIncrementId, [], null, $comment);

                        $updated++;
                    }
                }
            }

            if ($updated > 0) {
                $this->messageManager->addSuccessMessage(__('%1 request(s) approved.', $updated));
            } else {
                $this->messageManager->addNoticeMessage(__('No requests were approved. Only requests with "New" status can be approved.'));
            }
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->messageManager->addExceptionMessage($e, __('Something went wrong during mass approval.'));
        }

        return $this->resultRedirectFactory->create()->setPath('*/*/index');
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
