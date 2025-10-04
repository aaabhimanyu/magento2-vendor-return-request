<?php
/**
 * Vendor Return Request Module
 *
 * @author    Abhimanyu Kumar Gupta <abhimanyukumargupta@gmail.com>
 * @link      https://www.linkedin.com/in/aaabhimanyu/
 */
namespace Vendor\ReturnRequest\Ui\Component\Listing\Column\Request;

use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;
use Magento\Store\Model\StoreManagerInterface;
use Vendor\ReturnRequest\Model\Source\Reason;
use Vendor\ReturnRequest\Service\HistoryService;

class Actions extends Column
{
    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;
    /**
     * @var Reason
     */
    protected $reason;

    /**
     * @var HistoryService
     */
    protected $historyService;

    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        StoreManagerInterface $storeManager,
        Reason $reason,
        HistoryService $historyService,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
        $this->storeManager = $storeManager;
        $this->reason = $reason;
        $this->historyService = $historyService;
    }

    public function prepareDataSource(array $dataSource)
    {
        if (isset($dataSource['data']['items'])) {
            foreach ($dataSource['data']['items'] as &$item) {
                $name = $this->getData('name');

                // Main view
                $item[$name]['view'] = [
                    'label' => __('View Details'),
                    'class' => 'returnrequest actions view',
                    'popup' => [
                        'title' => __('Return Request #%1', $item['entity_id']),
                        'message' => $this->buildHtmlMessage($item),
                        'type' => 'html',
                        'render' => 'html'
                    ]
                ];

                // History view
                $history = $this->historyService->getByRequestId($item['entity_id']);
                if ($history->getSize()) {
                    $item[$name]['history_view'] = [
                        'label' => __('View History Details'),
                        'class' => 'returnrequest actions view',
                        'popup' => [
                            'title' => __('Return Request History for Request #%1', $item['entity_id']),
                            'message' => $this->historyService->buildHtmlHistoryMessage($history->getData()),
                            'type' => 'html',
                            'render' => 'html',
                        ],
                    ];
                }
            }
        }
//        echo "<pre>"; print_r($dataSource); die;
        return $dataSource;
    }


    /**
     * Build HTML message in Magento table style
     */
    protected function buildHtmlMessage(array $item)
    {
        $createdAt = '';
        if (!empty($item['created_at'])) {
            $createdAt = date('n/j/y, g:i A', strtotime($item['created_at']));
        }

        $mediaUrl = $this->storeManager->getStore()->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA);
        $mediaDir = $this->storeManager->getStore()->getBaseMediaDir();
        $imageHtml = '';

        if (!empty($item['image'])) {
            $fullImageUrl = $mediaUrl . $item['image'];
            $fullImagePath = $mediaDir . '/' . $item['image'];

            if (file_exists($fullImagePath) && is_file($fullImagePath)) {
                $imageHtml = '<div class="return-image-container">
                <a href="' . $fullImageUrl . '" target="_blank" class="preview-image">
                    <img src="' . $fullImageUrl . '" 
                         alt="Return Image" 
                         class="admin__control-thumbnail"
                         style="max-width: 200px;max-height: 200px;margin-left: -168px;
                         margin-top: -35px;border: 2px solid #D6D6D9;padding: 5px;"/>
                </a>
            </div>';
            } else {
                $imageHtml = '<span class="image-error" style="color: #e22626;">'
                    . __('Image file not found') . '</span>';
            }
        } else {
            $imageHtml = '<span class="no-image" style="color: #7d7d7d;">'
                . __('No image uploaded') . '</span>';
        }

        $html = '<table class="admin__table-secondary" style="width:100%; border-collapse: collapse;">';
        $html .= $this->buildRow('Return ID', $item['entity_id'] ?? '');
        $html .= $this->buildRow('Order ID', $item['order_id'] ?? '');
        $html .= $this->buildRow('Customer Email', $item['customer_email'] ?? '');
        $html .= $this->buildRow('Reason', $this->reason->getOptionText($item['reason']) ?? '');
        $html .= $this->buildRow('Description', $item['description'] ?? '');
        $html .= $this->buildRow('Status', ucfirst($item['status'] ?? ''));
        $html .= $this->buildRow('Created At', $createdAt ?? '');
        $html .= $this->buildRow('Image', $imageHtml);
        $html .= '</table>';

        return $html;
    }

    protected function buildRow($label, $value)
    {
        $thStyle = 'text-align: left; padding: 13px; width: 20%; border-bottom: 1px solid #ddd;';
        $tdStyle = 'padding: 13px; border-bottom: 1px solid #ddd;';

        // Special handling for Description
        if ($label === 'Description') {
            $tdStyle .= ' max-width: 350px; word-wrap: break-word; white-space: pre-wrap;';
        }

        // Special handling for Image
        if ($label === 'Image') {
            $tdStyle .= ' vertical-align: middle;';
        }

        return '<tr>
            <th style="' . $thStyle . '">' . __($label) . '</th>
            <td style="' . $tdStyle . '">' . $value . '</td>
        </tr>';
    }


}
