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
use Magento\Framework\View\Result\PageFactory;
use Magento\Customer\Model\Session;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Registry;

/**
 * Class View
 * Controller for rendering individual return request view for customer
 */
class View extends Action
{
    /**
     * @var PageFactory
     */
    protected $resultPageFactory;

    /**
     * @var Session
     */
    protected $customerSession;

    /**
     * @var Registry
     */
    protected $coreRegistry;

    /**
     * Constructor
     *
     * @param Context $context
     * @param PageFactory $resultPageFactory
     * @param Session $customerSession
     * @param Registry $coreRegistry
     */
    public function __construct(
        Context $context,
        PageFactory $resultPageFactory,
        Session $customerSession,
        Registry $coreRegistry
    ) {
        parent::__construct($context);
        $this->resultPageFactory = $resultPageFactory;
        $this->customerSession = $customerSession;
        $this->coreRegistry = $coreRegistry;
    }

    /**
     * Execute the controller to display return request details page
     *
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        // Redirect to login if customer is not logged in
        if (!$this->customerSession->isLoggedIn()) {
            return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)
                ->setUrl($this->_url->getUrl('customer/account/login'));
        }

        $id = $this->getRequest()->getParam('id');
        if (!$id) {
            $this->messageManager->addErrorMessage(__('Invalid return request.'));
            return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)
                ->setUrl($this->_url->getUrl('returnrequest/customer/index'));
        }

        // Unregister previous value to avoid conflict
        if ($this->coreRegistry->registry('return_request_id')) {
            $this->coreRegistry->unregister('return_request_id');
        }

        // Register current return request ID
        $this->coreRegistry->register('return_request_id', $id);

        $resultPage = $this->resultPageFactory->create();

        // Set active sidebar navigation
        if ($navigationBlock = $resultPage->getLayout()->getBlock('customer_account_navigation')) {
            $navigationBlock->setActive('returnrequest/customer');
        }

        // Set page title
        $resultPage->getConfig()->getTitle()->set(__('My Return Request'));

        return $resultPage;
    }
}
