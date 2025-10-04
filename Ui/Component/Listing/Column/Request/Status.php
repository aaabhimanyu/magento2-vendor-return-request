<?php
/**
 * Vendor Return Request Module
 *
 * @author    Abhimanyu Kumar Gupta <abhimanyukumargupta@gmail.com>
 * @link      https://www.linkedin.com/in/aaabhimanyu/
 */
namespace Vendor\ReturnRequest\Ui\Component\Listing\Column\Request;

use Magento\Ui\Component\Listing\Columns\Column;
use Vendor\ReturnRequest\Model\Source\Status as SourceStatus;

class Status extends Column
{
    /**
     * Status color mapping
     *
     * @var array
     */
    protected $statusColors = [
        SourceStatus::STATUS_NEW => [
            'background' => '#fffbbb',
            'color' => '#6f4400'
        ],
        SourceStatus::STATUS_APPROVED => [
            'background' => '#e5f7e1',
            'color' => '#006400'
        ],
        SourceStatus::STATUS_REJECTED => [
            'background' => '#fae5e5',
            'color' => '#8f0b00'
        ]
    ];

    /**
     * Prepare Data Source
     *
     * @param array $dataSource
     * @return array
     */
    public function prepareDataSource(array $dataSource)
    {
        if (isset($dataSource['data']['items'])) {
            $fieldName = $this->getData('name');
            foreach ($dataSource['data']['items'] as &$item) {
                if (!isset($item[$fieldName])) {
                    continue;
                }

                $statusCode = $item[$fieldName];
                $label = $this->getLabel($statusCode);
                $colors = $this->getStatusColors($statusCode);

                $item[$fieldName . '_html'] = $this->createStatusBadge($label, $colors);
            }
        }
        return $dataSource;
    }

    /**
     * Create styled status badge HTML
     *
     * @param string $label
     * @param array $colors
     * @return string
     */
    protected function createStatusBadge($label, array $colors)
    {
        return sprintf(
            '<span style="
                display: inline-block;
                background: %s;
                color: %s;
                font-size: 12px;
                font-weight: bold;
                padding: 4px 12px;
                border-radius: 4px;
                line-height: 1.2;
                min-width: 70px;
                text-align: center;
            ">%s</span>',
            $colors['background'],
            $colors['color'],
            $label
        );
    }

    /**
     * Get status colors
     *
     * @param string $statusCode
     * @return array
     */
    protected function getStatusColors($statusCode)
    {
        return $this->statusColors[$statusCode] ?? [
                'background' => '#f5f5f5',
                'color' => '#333333'
            ];
    }

    /**
     * Get human-readable status label
     *
     * @param string $code
     * @return \Magento\Framework\Phrase
     */
    protected function getLabel($code)
    {
        switch ($code) {
            case SourceStatus::STATUS_NEW:
                return __('New');
            case SourceStatus::STATUS_APPROVED:
                return __('Approved');
            case SourceStatus::STATUS_REJECTED:
                return __('Rejected');
            default:
                return __('Unknown');
        }
    }
}
