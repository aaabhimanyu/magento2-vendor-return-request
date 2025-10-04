<?php
/**
 * Vendor Return Request Module
 *
 * @author    Abhimanyu Kumar Gupta <abhimanyukumargupta@gmail.com>
 * @link      https://www.linkedin.com/in/aaabhimanyu/
 */
namespace Vendor\ReturnRequest\Model;

use Magento\Framework\Model\AbstractModel;
use Vendor\ReturnRequest\Model\ResourceModel\StatusHistory as StatusHistoryResourceModel;

class StatusHistory extends AbstractModel
{
    protected function _construct()
    {
        $this->_init(StatusHistoryResourceModel::class);
    }
}
