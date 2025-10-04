<?php
/**
 * Vendor Return Request Module
 *
 * @author    Abhimanyu Kumar Gupta <abhimanyukumargupta@gmail.com>
 * @link      https://www.linkedin.com/in/aaabhimanyu/
 */
namespace Vendor\ReturnRequest\Api;

interface RefundProcessorInterface
{
    /**
     * Process refund for return request
     *
     * @param string $orderIncrementId
     * @param array $itemsToRefund
     * @param float|null $amount
     * @param string|null $comment
     * @return bool
     */
    public function processRefundForReturn(
        $orderIncrementId,
        array $itemsToRefund = [],
        $amount = null,
        $comment = null
    );
}
