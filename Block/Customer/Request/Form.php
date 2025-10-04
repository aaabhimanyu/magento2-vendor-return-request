<?php
/**
 * Vendor Return Request Module
 *
 * @author    Abhimanyu Kumar Gupta <abhimanyukumargupta@gmail.com>
 * @link      https://www.linkedin.com/in/aaabhimanyu/
 */
namespace Vendor\ReturnRequest\Block\Customer\Request;

use Magento\Sales\Model\Order as MagentoOrderModel;
use Magento\Framework\View\Element\Template;
use Magento\Framework\Escaper;
use Vendor\ReturnRequest\Service\LoggerService;
use Vendor\ReturnRequest\Model\ResourceModel\Request\CollectionFactory as RequestCollectionFactory;


/**
 * Class Form
 *
 * Handles return request form logic for customer account area.
 */
class Form extends Template
{
    /**
     * @var \Magento\Sales\Model\OrderFactory
     */
    protected $orderFactory;

    /**
     * @var \Magento\Framework\Session\Generic
     */
    protected $generic;

    /**
     * @var \Magento\Sales\Model\ResourceModel\Order\CollectionFactory
     */
    public $salesOrderFactory;

    /**
     * @var \Magento\Customer\Helper\Session\CurrentCustomer
     */
    protected $currentCustomer;

    /**
     * @var \Vendor\ReturnRequest\Model\Source\Reason
     */
    protected $returnReasonSource;

    /**
     * @var Escaper
     */
    protected $escaper;

    /**
     * @var RequestCollectionFactory
     */
    protected $requestCollection;

    /**
     * @var LoggerService
     */
    protected $logger;

    /**
     * Form constructor.
     * @param \Magento\Framework\Session\Generic $generic
     * @param Template\Context $context
     * @param \Magento\Sales\Model\OrderFactory $orderFactory
     * @param \Magento\Sales\Model\ResourceModel\Order\CollectionFactory $salesOrderFactory
     * @param \Magento\Customer\Helper\Session\CurrentCustomer $currentCustomer
     * @param \Vendor\ReturnRequest\Model\Source\Reason $returnReasonSource
     * @param Escaper $escaper
     * @param RequestCollectionFactory $requestCollection
     * @param LoggerService $logger
     * @param array $data
     */
    public function __construct(
        \Magento\Framework\Session\Generic $generic,
        \Magento\Framework\View\Element\Template\Context $context,
        \Magento\Sales\Model\OrderFactory $orderFactory,
        \Magento\Sales\Model\ResourceModel\Order\CollectionFactory $salesOrderFactory,
        \Magento\Customer\Helper\Session\CurrentCustomer $currentCustomer,
        \Vendor\ReturnRequest\Model\Source\Reason $returnReasonSource,
        Escaper $escaper,
        RequestCollectionFactory $requestCollection,
        LoggerService $logger,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->generic = $generic;
        $this->orderFactory = $orderFactory;
        $this->salesOrderFactory = $salesOrderFactory;
        $this->currentCustomer = $currentCustomer;
        $this->returnReasonSource = $returnReasonSource;
        $this->escaper = $escaper;
        $this->requestCollection = $requestCollection;
        $this->logger = $logger;
    }

    /**
     * Prepare layout and set page title
     *
     * @return \Magento\Framework\View\Element\Template
     */
    protected function _prepareLayout()
    {
        $this->pageConfig->getTitle()->set($this->getTitle());
        return parent::_prepareLayout();
    }

    /**
     * Get the page title
     *
     * @return string
     */
    public function getTitle()
    {
        if ($title = $this->getData('title')) {
            return $title;
        }
        return __('Request New Return');
    }


    /**
     * Get URL for Back Listing Page
     *
     * @return string
     */
    public function getBackUrl()
    {
        return $this->getUrl('returnrequest/customer/index');
    }

    /**
     * Get save (form submit) URL for the return request
     *
     * @return string
     */
    public function getSaveUrl()
    {
        return $this->_urlBuilder->getUrl('returnrequest/customer/save', ['_secure' => true]);
    }

    /**
     * Retrieve customer object if logged in.
     *
     * @return \Magento\Customer\Api\Data\CustomerInterface|null
     */
    public function getCustomer()
    {
        try {
            return $this->currentCustomer->getCustomer();
        } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
            $this->logger->error('Exception on the getCustomer , Exception : ' . $e->getMessage()
                , ['method' => __METHOD__]);
            return null;
        }
    }

    /**
     * Retrieve a list of completed orders for the currently logged-in customer.
     *
     * This method returns an array of orders formatted for use in a dropdown/select element.
     * Each entry includes the order ID and a label with the increment ID and creation date.
     *
     * @return array [['value' => order ID, 'label' => '#100000001 - 2025-07-12 15:40:22'], ...]
     */
    /**
     * Retrieve eligible customer orders for return requests
     *
     * @return array
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function getCustomerOrders()
    {
        $returnArray = [];
        $customer = $this->getCustomer();

        if (!$customer || !$customer->getId()) {
            $this->generic->setError(__('Please log in to view your orders.'));
            return $returnArray;
        }

        try {
            // Load completed orders with necessary fields only
            $orderCollection = $this->salesOrderFactory->create()
                ->addFieldToSelect(['increment_id', 'created_at'])
                ->addFieldToFilter('customer_id', $customer->getId())
                ->addFieldToFilter('status', ['in' => [MagentoOrderModel::STATE_COMPLETE]])
                ->setOrder('created_at', \Magento\Framework\Data\Collection::SORT_ORDER_DESC);

            // Get order IDs with existing returns
            $returnedOrderIds = $this->requestCollection->create()
                ->addFieldToFilter('customer_email', $customer->getEmail())
                ->getColumnValues('order_id');

            // Prepare options
            foreach ($orderCollection as $order) {
                $incrementId = $order->getIncrementId();
                $hasReturn = in_array($incrementId, $returnedOrderIds, true);

                $returnArray[] = [
                    'value' => $incrementId,
                    'label' => '#' . $incrementId,
                    'disabled' => $hasReturn,
                    'title' => $hasReturn ? __('Return already requested for this order') : ''
                ];
            }
        } catch (\Exception $e) {
            $this->logger->error('Exception on Prepare the getCustomerOrders , Exception : ' . $e->getMessage()
                , ['method' => __METHOD__]);
            throw new \Magento\Framework\Exception\LocalizedException(
                __('Unable to load orders. Please try again later.')
            );
        }

        return $returnArray;
    }
    /**
     * Get return reason options
     *
     * @return array
     */
    public function getReturnReasons()
    {
        return $this->returnReasonSource->toOptionArray();
    }

    /**
     * Get Magento Escaper instance
     *
     * @return Escaper
     */
    public function getEscaper()
    {
        return $this->escaper;
    }

    /**
     * Get maximum allowed file size in bytes for file uploads.
     *
     * @return int
     */
    public function getMaxFileSize()
    {
        $bytes = 2 * 1024 * 1024;
        return $bytes; // 2 MB = 2,097,152 bytes
    }


    /**
     * Get allowed file extensions for upload.
     * @return string
     */
    public function getAllowedFileExtensions()
    {
        $exts = ['jpg', 'jpeg', 'png', 'gif'];
        return '.' . implode(',.', $exts); // returns ".jpg,.jpeg,.png,.gif"
    }




}
