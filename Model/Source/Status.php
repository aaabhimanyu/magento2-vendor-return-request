<?php
/**
 * Vendor Return Request Module
 *
 * @author    Abhimanyu Kumar Gupta <abhimanyukumargupta@gmail.com>
 * @link      https://www.linkedin.com/in/aaabhimanyu/
 */
namespace Vendor\ReturnRequest\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;

/**
 * Class Status
 * Provides return request statuses for dropdowns, grids, etc.
 */
class Status implements OptionSourceInterface
{
    /**#@+
     * Return request statuses
     */
    public const STATUS_NEW = 'new';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    /**#@-*/

    /**
     * Get status options as value-label pairs for dropdowns
     *
     * @return array[]
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::STATUS_NEW, 'label' => __('New')],
            ['value' => self::STATUS_APPROVED, 'label' => __('Approved')],
            ['value' => self::STATUS_REJECTED, 'label' => __('Rejected')],
        ];
    }

    /**
     * Get options as value => label array
     *
     * @return array
     */
    public function getOptionArray(): array
    {
        return array_column($this->toOptionArray(), 'label', 'value');
    }

    /**
     * Get label for a given status value
     *
     * @param string $value
     * @return Phrase|string
     */
    public function getOptionText(string $value)
    {
        foreach ($this->toOptionArray() as $option) {
            if ($option['value'] === $value) {
                return $option['label'];
            }
        }

        return '';
    }
}
