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
use Magento\Framework\Registry;
use Magento\Framework\Filesystem\Driver\File as FileDriver;
use Magento\Framework\Filesystem;
use Magento\Framework\App\Filesystem\DirectoryList;


/**
 * Customer Return Request View Block
 *
 * Handles display of individual return request details for customers
 */
class View extends Template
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
     * @var Registry
     */
    protected $coreRegistry;

    /**
     * @var Filesystem
     */
    protected $mediaDirectory;

    /**
     * @var FileDriver
     */
    protected $fileDriver;

    /**
     * View constructor.
     * @param Context $context
     * @param CustomerSession $customerSession
     * @param Escaper $escaper
     * @param CollectionFactory $collectionFactory
     * @param LoggerService $logger
     * @param RequestInterface $request
     * @param Registry $coreRegistry
     * @param Filesystem $filesystem
     * @param FileDriver $fileDriver
     * @param array $data
     */
    public function __construct(
        Context $context,
        CustomerSession $customerSession,
        Escaper $escaper,
        CollectionFactory $collectionFactory,
        LoggerService $logger,
        RequestInterface $request,
        Registry $coreRegistry,
        Filesystem $filesystem,
        FileDriver $fileDriver,
        array $data = []
    )
    {
        parent::__construct($context, $data);
        $this->customerSession = $customerSession;
        $this->escaper = $escaper;
        $this->collectionFactory = $collectionFactory;
        $this->logger = $logger;
        $this->request = $request;
        $this->coreRegistry = $coreRegistry;
        $this->mediaDirectory = $filesystem->getDirectoryRead(DirectoryList::MEDIA);
        $this->fileDriver = $fileDriver;
    }

    /**
     * Get current return request filtered by customer and ID
     *
     * @return DataObject|null
     */
    public function getCurrentRequest()
    {
        if (!$this->customerSession->isLoggedIn()) {
            $this->logger->debug('Customer is not logged in');
            return null;
        }

        $requestId = $this->coreRegistry->registry('return_request_id');
        if (!$requestId) {
            $requestId = $this->request->getParam('id');
        }

        if (!$requestId) {
            return null;
        }

        $customerEmail = $this->customerSession->getCustomer()->getEmail();
        try {
            $collection = $this->collectionFactory->create();
            $collection->addFieldToFilter('entity_id', $requestId)
                ->addFieldToFilter('customer_email', $customerEmail)
                ->setPageSize(1);
            return $collection->getFirstItem();
        } catch (\Exception $e) {
            $this->logger->error('Error loading return request: ' . $e->getMessage());
            return null;
        }
    }


    /**
     * Get Escaper instance
     *
     * @return Escaper
     */
    public function getEscaper()
    {
        return $this->escaper;
    }

    /**
     * Get URL for new return request
     *
     * @return string
     */
    public function getNewRequestUrl()
    {
        return $this->getUrl('returnrequest/customer/new');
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
     * Format date and time
     *
     * @param string $datetime
     * @param int $dateType
     * @param int $timeType
     * @return string
     */
    public function formatDateTime(
        $datetime,
        $dateType = \IntlDateFormatter::SHORT,
        $timeType = \IntlDateFormatter::SHORT
    )
    {
        return $this->formatDate($datetime, $dateType, true, $timeType);
    }

    /**
     * @param $path
     * @return string|null
     * @throws \Magento\Framework\Exception\FileSystemException
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getMediaUrlIfExists($path)
    {
        $absolutePath = $this->mediaDirectory->getAbsolutePath($path);
        if ($this->fileDriver->isExists($absolutePath)) {
            return $this->_storeManager->getStore()->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA) . $path;
        }
        return null;
    }
}
