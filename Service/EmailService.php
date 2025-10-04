<?php
/**
 * Vendor Return Request Module
 *
 * @author    Abhimanyu Kumar Gupta <abhimanyukumargupta@gmail.com>
 * @link      https://www.linkedin.com/in/aaabhimanyu/
 */
namespace Vendor\ReturnRequest\Service;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Translate\Inline\StateInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\App\Area;
use Magento\Store\Model\ScopeInterface;
use Vendor\ReturnRequest\Service\LoggerService;
use Exception;

class EmailService
{
    const XML_PATH_EMAIL_ENABLED = 'sales/return_request/notify_admin_email';
    const XML_PATH_EMAIL_SENDER = 'sales_email/order/identity';
    const XML_PATH_EMAIL_ADMIN_RECIPIENT = 'sales/return_request/admin_notification_email';
    const XML_EMAIL_TEMPLATE = 'return_request_new_request_admin_template';

    /**
     * @var TransportBuilder
     */
    protected $transportBuilder;
    /**
     * @var StateInterface
     */
    protected $inlineTranslation;
    /**
     * @var ScopeConfigInterface
     */
    protected $scopeConfig;
    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;
    /**
     * @var \Vendor\ReturnRequest\Service\LoggerService
     */
    protected $logger;

    public function __construct(
        TransportBuilder $transportBuilder,
        StateInterface $inlineTranslation,
        ScopeConfigInterface $scopeConfig,
        StoreManagerInterface $storeManager,
        LoggerService $logger
    ) {
        $this->transportBuilder = $transportBuilder;
        $this->inlineTranslation = $inlineTranslation;
        $this->scopeConfig = $scopeConfig;
        $this->storeManager = $storeManager;
        $this->logger = $logger;
    }

    /**
     * Universal email sending method
     *
     * @param string|array $email
     * @param string $template
     * @param array $vars
     * @return bool
     */
    public function sendMail($email, $template, array $vars = [])
    {
        // Suspend inline translation for email rendering
        $this->inlineTranslation->suspend();
        try {
            // Fetch email sender identity from config (e.g., sales, support, general)
            $identity = $this->scopeConfig->getValue(
                self::XML_PATH_EMAIL_SENDER,
                ScopeInterface::SCOPE_STORE,
                $this->getStoreId()
            );

            $sender = [
                'email' => $this->scopeConfig->getValue(
                    "trans_email/ident_{$identity}/email",
                    ScopeInterface::SCOPE_STORE,
                    $this->getStoreId()
                ),
                'name' => $this->scopeConfig->getValue(
                    "trans_email/ident_{$identity}/name",
                    ScopeInterface::SCOPE_STORE,
                    $this->getStoreId()
                )
            ];

            $emailAddress = trim((string)$email);

            if (empty($emailAddress)) {
                throw new \InvalidArgumentException('Recipient email address cannot be empty');
            }

            $transport = $this->transportBuilder
                ->setTemplateIdentifier($template)
                ->setTemplateOptions([
                    'area' => Area::AREA_FRONTEND,
                    'store' => $this->getStoreId()
                ])
                ->setTemplateVars($vars)
                ->setFrom($sender)
                ->addTo($emailAddress)
                ->getTransport();

            $transport->sendMessage();
        } catch (Exception $e) {
            $this->logger->error(
                'Return request email sending failed: ' . $e->getMessage(),
                [
                    'template' => $template,
                    'recipients' => $email,
                    'data' => $vars,
                    'path' => __METHOD__
                ]
            );
        }
        // Resume inline translation
        $this->inlineTranslation->resume();
        return $this;
    }

    /**
     * Send return request notification (wrapper for sendMail)
     *
     * @param array $returnData
     * @return bool
     */
    public function sendReturnRequestNotification(array $returnData)
    {
        if (!$this->isEmailEnabled()) {
            $this->logger->warning('Return request emails are disabled in configuration');
            return false;
        }
        $recipient = $this->getAdminRecipient();
        if (empty($recipient)) {
            $this->logger->error('Failed To send mail | No admin recipient email configured', ['path' => __METHOD__]);
            return false;
        }

        $vars = [
            'order_id' => $returnData['order_id'] ?? '',
            'customer_email' => $returnData['customer_email'] ?? '',
            'reason' => $returnData['reason'] ?? 'Not specified',
            'description' => $returnData['description'] ?? '',
            'image' => $returnData['image'] ?? null,
            'created_at' => $this->formatDateTime($returnData['created_at'] ?? 'now')
        ];

        return $this->sendMail($recipient, self::XML_EMAIL_TEMPLATE, $vars);
    }

    /**
     * Check if email notifications are enabled
     */
    protected function isEmailEnabled()
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_EMAIL_ENABLED,
            ScopeInterface::SCOPE_STORE,
            $this->getStoreId()
        );
    }

    /**
     * Get admin recipient email
     */
    protected function getAdminRecipient()
    {
        $email = $this->scopeConfig->getValue(
            self::XML_PATH_EMAIL_ADMIN_RECIPIENT,
            ScopeInterface::SCOPE_STORE,
            $this->getStoreId()
        );

        return $email ? $email : $this->scopeConfig->getValue(
            'trans_email/ident_general/email',
            ScopeInterface::SCOPE_STORE,
            $this->getStoreId()
        );
    }

    /**
     * Format datetime
     */
    protected function formatDateTime($dateTime = 'now')
    {
        try {
            if (!$dateTime instanceof \DateTimeInterface) {
                $dateTime = new \DateTime($dateTime);
            }
            return $dateTime->format('n/j/y, g:i A');
        } catch (\Exception $e) {
            return (new \DateTime())->format('n/j/y, g:i A');
        }
    }

    /**
     * Get current store ID
     */
    protected function getStoreId()
    {
        try {
            return $this->storeManager->getStore()->getId();
        } catch (\Exception $e) {
            return \Magento\Store\Model\Store::DEFAULT_STORE_ID;
        }
    }
}
