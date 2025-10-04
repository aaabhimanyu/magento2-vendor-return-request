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
 * Class Reason
 * Provides predefined return reasons for dropdowns and UI components.
 */
class Reason implements OptionSourceInterface
{
    public const REASON_DAMAGED     = 'damaged';
    public const REASON_WRONG_ITEM  = 'wrong_item';
    public const REASON_DEFECTIVE   = 'defective';
    public const REASON_NOT_NEEDED  = 'not_needed';
    public const REASON_OTHER       = 'other';

    /**
     * Get reason options as value-label pairs (for dropdown/select fields)
     *
     * @return array[]
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::REASON_DAMAGED,    'label' => __('Damaged Product')],
            ['value' => self::REASON_WRONG_ITEM, 'label' => __('Wrong Item Shipped')],
            ['value' => self::REASON_DEFECTIVE,  'label' => __('Defective Product')],
            ['value' => self::REASON_NOT_NEEDED, 'label' => __('No Longer Needed')],
            ['value' => self::REASON_OTHER,      'label' => __('Other Reason')],
        ];
    }

    /**
     * Get options as value => label array (for quick access, e.g., grids)
     *
     * @return array
     */
    public function getOptionArray(): array
    {
        return array_column($this->toOptionArray(), 'label', 'value');
    }

    /**
     * Get label text for given value
     *
     * @param string $value
     * @return Phrase|string
     */
    public function getOptionText(string $value)
    {
        $options = $this->getOptionArray();
        return $options[$value] ?? '';
    }
}
