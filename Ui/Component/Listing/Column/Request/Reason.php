<?php
/**
 * Vendor Return Request Module
 *
 * @author    Abhimanyu Kumar Gupta <abhimanyukumargupta@gmail.com>
 * @link      https://www.linkedin.com/in/aaabhimanyu/
 */
namespace Vendor\ReturnRequest\Ui\Component\Listing\Column\Request;

use Magento\Ui\Component\Listing\Columns\Column;
use Vendor\ReturnRequest\Model\Source\Reason as SourceReason;

class Reason extends Column
{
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

                $reasonCode = $item[$fieldName];
                $label = $this->getLabel($reasonCode);

                $item[$fieldName . '_html'] = sprintf(
                    '<span style="
                        display: inline-block;
                        background: #e5f5fa;
                        color: #005b8c;
                        font-size: 12px;
                        font-weight: bold;
                        padding: 4px 12px;
                        border-radius: 4px;
                        line-height: 1.2;
                    ">%s</span>',
                    $label
                );
            }
        }

        return $dataSource;
    }

    /**
     * Get human-readable label from reason code
     */
    protected function getLabel($code)
    {
        switch ($code) {
            case SourceReason::REASON_DAMAGED:
                return __('Damaged Product');
            case SourceReason::REASON_WRONG_ITEM:
                return __('Wrong Item Shipped');
            case SourceReason::REASON_DEFECTIVE:
                return __('Defective Product');
            case SourceReason::REASON_NOT_NEEDED:
                return __('No Longer Needed');
            case SourceReason::REASON_OTHER:
                return __('Other');
            default:
                return __('Unknown');
        }
    }
}
