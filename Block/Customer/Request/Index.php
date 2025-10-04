<?php
/**
 * Vendor Return Request Module
 *
 * @author    Abhimanyu Kumar Gupta <abhimanyukumargupta@gmail.com>
 * @link      https://www.linkedin.com/in/aaabhimanyu/
 */
namespace Vendor\ReturnRequest\Block\Customer\Request;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\Escaper;
use Vendor\ReturnRequest\Model\ResourceModel\Request\CollectionFactory;
use Magento\Framework\DataObject;
use Vendor\ReturnRequest\Service\LoggerService;
use Magento\Framework\App\RequestInterface;

/**
 * Block for displaying customer's return request list
 */
class Index extends Template
{
    /**
     * @var CustomerSession
     */
    protected $customerSession;

    /**
     * @var Escaper
     */
    protected $escaper;

    /**
     * @var CollectionFactory
     */
    protected $collectionFactory;

    /**
     * @var LoggerService
     */
    protected $logger;

    /**
     * @var RequestInterface
     */
    protected $request;

    /**
     * Constructor
     *
     * @param Context $context
     * @param CustomerSession $customerSession
     * @param Escaper $escaper
     * @param CollectionFactory $collectionFactory
     * @param LoggerService $logger
     * @param RequestInterface $request
     * @param array $data
     */
    public function __construct(
        Context $context,
        CustomerSession $customerSession,
        Escaper $escaper,
        CollectionFactory $collectionFactory,
        LoggerService $logger,
        RequestInterface $request,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->customerSession = $customerSession;
        $this->escaper = $escaper;
        $this->collectionFactory = $collectionFactory;
        $this->logger = $logger;
        $this->request = $request;
    }

    /**
     * Get customer return requests collection
     *
     * @return \Vendor\ReturnRequest\Model\ResourceModel\Request\Collection|array
     */
    public function getRequests()
    {
        if (!$this->customerSession->isLoggedIn()) {
            $this->logger->debug('Customer is not logged in');
            return [];
        }

        $customerEmail = $this->customerSession->getCustomer()->getEmail();
        try {
            /** @var \Vendor\ReturnRequest\Model\ResourceModel\Request\Collection $collection */
            $collection = $this->collectionFactory->create();
            $collection->addFieldToFilter('customer_email', $customerEmail)
                ->setOrder('created_at', 'DESC');

            // Add pagination
            $page = (int)$this->request->getParam('p', 1);
            $pageSize = (int)$this->request->getParam('limit', 5);

            $collection->setPageSize($pageSize);
            $collection->setCurPage($page);

            return $collection;
        } catch (\Exception $e) {
            $this->logger->error('Error loading return requests: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get pager HTML
     *
     * @return string
     */
    public function getPagerHtml()
    {
        $pagerBlock = $this->getChildBlock('return_request_list_pager');

        if ($pagerBlock instanceof \Magento\Framework\DataObject) {
            $pagerBlock->setAvailableLimit($this->getAvailableLimits())
                ->setShowPerPage(true)
                ->setCollection($this->getRequests());

            return $pagerBlock->toHtml();
        }

        return '';
    }

    /**
     * Get available limits for pagination
     *
     * @return array
     */
    public function getAvailableLimits()
    {
        return [5 => 5, 10 => 10, 20 => 20, 50 => 50];
    }

    /**
     * Get limit URL
     *
     * @param int $limit
     * @return string
     */
    public function getLimitUrl($limit)
    {
        return $this->getUrl('*/*/*', [
            '_current' => true,
            '_use_rewrite' => true,
            '_query' => ['limit' => $limit]
        ]);
    }

    /**
     * Check if current limit is active
     *
     * @param int $limit
     * @return bool
     */
    public function isLimitCurrent($limit)
    {
        return $limit == $this->request->getParam('limit', 5);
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
     * Generate URL to view a return request
     *
     * @param DataObject $request
     * @return string
     */
    public function getViewUrl(DataObject $request)
    {
        return $this->getUrl('returnrequest/customer/view', ['id' => $request->getId()]);
    }

    /**
     * Get the URL for submitting a new return request
     *
     * @return string
     */
    public function getNewRequestUrl()
    {
        return $this->getUrl('returnrequest/customer/new');
    }

    /**
     * Format date and time using Magento's formatter
     *
     * @param string $datetime
     * @return string
     */
    public function formatDateTime($datetime)
    {
        return $this->formatDate($datetime, \IntlDateFormatter::SHORT, true);
    }
}
