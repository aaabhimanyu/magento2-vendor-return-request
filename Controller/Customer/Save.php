<?php
/**
 * Vendor Return Request Module
 *
 * @author    Abhimanyu Kumar Gupta <abhimanyukumargupta@gmail.com>
 * @link      https://www.linkedin.com/in/aaabhimanyu/
 */
namespace Vendor\ReturnRequest\Controller\Customer;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Sales\Model\OrderRepository;
use Magento\Framework\Filesystem;
use Magento\MediaStorage\Model\File\UploaderFactory;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Request\Http as HttpRequest;
use Vendor\ReturnRequest\Service\LoggerService;
use Vendor\ReturnRequest\Service\EmailService;
use Vendor\ReturnRequest\Service\RequestService;
use Magento\Framework\Api\SearchCriteriaBuilder;

/**
 * Class Save
 * Controller for handling return request submissions from customer account
 */
class Save extends Action
{
    /**
     * @var RedirectFactory
     */
    protected $redirectFactory;

    /**
     * @var CustomerSession
     */
    protected $customerSession;

    /**
     * @var OrderRepository
     */
    protected $orderRepository;

    /**
     * @var UploaderFactory
     */
    protected $uploaderFactory;

    /**
     * @var \Magento\Framework\Filesystem\Directory\WriteInterface
     */
    protected $mediaDirectory;

    /**
     * @var LoggerService
     */
    protected $logger;

    /**
     * @var EmailService
     */
    protected $emailService;

    /**
     * @var RequestService
     */
    protected $requestService;

    /**
     * @var SearchCriteriaBuilder
     */
    protected $searchCriteriaBuilder;


    /**
     * Save constructor.
     * @param Context $context
     * @param RedirectFactory $redirectFactory
     * @param CustomerSession $customerSession
     * @param OrderRepository $orderRepository
     * @param UploaderFactory $uploaderFactory
     * @param Filesystem $filesystem
     * @param LoggerService $logger
     * @param EmailService $emailService
     * @param RequestService $requestService
     * @param SearchCriteriaBuilder $searchCriteriaBuilder
     * @throws \Magento\Framework\Exception\FileSystemException
     */
    public function __construct(
        Context $context,
        RedirectFactory $redirectFactory,
        CustomerSession $customerSession,
        OrderRepository $orderRepository,
        UploaderFactory $uploaderFactory,
        Filesystem $filesystem,
        LoggerService $logger,
        EmailService $emailService,
        RequestService $requestService,
        SearchCriteriaBuilder $searchCriteriaBuilder
    ) {
        parent::__construct($context);
        $this->redirectFactory = $redirectFactory;
        $this->customerSession = $customerSession;
        $this->orderRepository = $orderRepository;
        $this->uploaderFactory = $uploaderFactory;
        $this->mediaDirectory = $filesystem->getDirectoryWrite(DirectoryList::MEDIA);
        $this->logger = $logger;
        $this->emailService = $emailService;
        $this->requestService = $requestService;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
    }

    /**
     * Handle POST form submission and save return request
     *
     * @return Redirect
     */
    public function execute()
    {
        /** @var Redirect $resultRedirect */
        $resultRedirect = $this->redirectFactory->create();
        $resultRedirect->setPath('*/*/index');

        if (!$this->getRequest()->isPost()) {
            return $resultRedirect;
        }

        if (!$this->customerSession->isLoggedIn()) {
            $this->messageManager->addErrorMessage(__('Please login to submit a return request.'));
            return $resultRedirect->setPath('customer/account/login');
        }

        try {
            $data = [];
            /** @var HttpRequest $request */
            $request = $this->getRequest();
            $postData = $request->getPostValue();
            $filesData = $request->getFiles();

            if (empty($postData['order_id'])) {
                throw new LocalizedException(__('Order ID is required.'));
            }

            $customer = $this->customerSession->getCustomer();
            $searchCriteria = $this->searchCriteriaBuilder
                ->addFilter('increment_id', $postData['order_id'])
                ->create();
            $orderList = $this->orderRepository->getList($searchCriteria)
            ->getItems();
            $order = reset($orderList);
            if (!$order || !$order->getId()) {
                throw new LocalizedException(__('The order was not found.'));
            }

            if ($order->getCustomerId() != (int)$customer->getId() || $order->getCustomerEmail() != $customer->getEmail()) {
                throw new LocalizedException(__('You are not authorized to request return for this order.'));
            }
            //prepare the data
            $data = [
                'order_id'       => $postData['order_id'],
                'customer_email' => $customer->getEmail(),
                'reason'         => $postData['reason'] ?? '',
                'description'    => $postData['description'] ?? '',
                'status'         => \Vendor\ReturnRequest\Model\Source\Status::STATUS_NEW
            ];
            if (!empty($filesData['image']['name'])) {
                $path = $this->processFileUpload($filesData['image']);
                $data['image'] = $path;
            }
            //db insertion data
            $this->requestService->saveReturnRequest($data);

            // Dispatch The Email
            $this->emailService->sendReturnRequestNotification($data);

            $this->messageManager->addSuccessMessage(
                __('Your return request has been submitted successfully.')
            );
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(
                __('An error occurred while processing your request. Please try again later.')
            );
            $this->logger->error(
                'Return request save data failed: ' . $e->getMessage(),
                [
                    'exception' => $e,
                    'path' => __METHOD__
                ]
            );
        }

        return $resultRedirect;
    }

    /**
     * Process file upload and attach image to model
     *
     * @param array $fileData
     * @return string|null
     * @throws \Exception
     */
    private function processFileUpload($fileData)
    {
        $path = null;
        $uploader = $this->uploaderFactory->create(['fileId' => 'image']);
        $uploader->setAllowedExtensions(['jpg', 'jpeg', 'png', 'gif']);
        $uploader->setAllowRenameFiles(true);
        $uploader->setFilesDispersion(true);

        $uploadPath = 'returnrequest';
        $target = $this->mediaDirectory->getAbsolutePath($uploadPath);

        if (!$this->mediaDirectory->isExist($uploadPath)) {
            $this->mediaDirectory->create($uploadPath);
        }

        $result = $uploader->save($target);
        if (isset($result['file'])) {
            $path = $uploadPath . $result['file'];
        }
        return $path;
    }

}
