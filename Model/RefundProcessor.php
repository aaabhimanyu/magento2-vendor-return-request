<?php
/**
 * Vendor Return Request Module
 *
 * @author    Abhimanyu Kumar Gupta <abhimanyukumargupta@gmail.com>
 * @link      https://www.linkedin.com/in/aaabhimanyu/
 */
namespace Vendor\ReturnRequest\Model;

use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\CreditmemoFactory;
use Magento\Sales\Model\Service\CreditmemoService;
use Magento\Framework\Exception\LocalizedException;
use Vendor\ReturnRequest\Service\LoggerService;
use Magento\Framework\Api\SearchCriteriaBuilder;

class RefundProcessor implements \Vendor\ReturnRequest\Api\RefundProcessorInterface
{
    /**
     * @var OrderRepositoryInterface
     */
    protected $orderRepository;

    /**
     * @var CreditmemoFactory
     */
    protected $creditmemoFactory;

    /**
     * @var CreditmemoService
     */
    protected $creditmemoService;

    /**
     * @var LoggerService
     */
    protected $logger;

     /**
     * @var SearchCriteriaBuilder
     */
    protected $searchCriteriaBuilder;

    /**
     * @param OrderRepositoryInterface $orderRepository
     * @param CreditmemoFactory $creditmemoFactory
     * @param CreditmemoService $creditmemoService
     * @param LoggerService $logger
     */
    public function __construct(
        OrderRepositoryInterface $orderRepository,
        CreditmemoFactory $creditmemoFactory,
        CreditmemoService $creditmemoService,
        LoggerService $logger,
        SearchCriteriaBuilder $searchCriteriaBuilder
    ) {
        $this->orderRepository = $orderRepository;
        $this->creditmemoFactory = $creditmemoFactory;
        $this->creditmemoService = $creditmemoService;
        $this->logger = $logger;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
    }

    /**
     * Process refund for a return request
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
    ) {
        try {
            $order = $this->getOrderByIncrementId($orderIncrementId);
            $this->validateOrderForRefund($order);

            $creditmemo = $this->createCreditMemo($order, $itemsToRefund, $amount, $comment);
            $this->creditmemoService->refund($creditmemo);

            $this->logger->info(
                sprintf('Successfully processed refund for order #%s', $orderIncrementId),
                ['amount' => $amount, 'items' => $itemsToRefund]
            );

            return true;
        } catch (LocalizedException $e) {
            $this->logger->error(
                sprintf('Refund processing failed for order #%s', $orderIncrementId),
                ['error' => $e->getMessage()]
            );
            return false;
        }
    }

    /**
     * Get order by increment ID
     *
     * @param string $orderIncrementId
     * @return \Magento\Sales\Api\Data\OrderInterface
     * @throws LocalizedException
     */
    protected function getOrderByIncrementId($orderIncrementId)
    {
        $searchCriteria = $this->searchCriteriaBuilder
                ->addFilter('increment_id', $orderIncrementId)
                ->create();
        $orderList = $this->orderRepository->getList($searchCriteria)
            ->getItems();
        $order = reset($orderList);
        if (!$order->getId()) {
            throw new LocalizedException(__('Order %1 does not exist', $orderIncrementId));
        }
        return $order;
    }

    /**
     * Validate if order can be refunded
     *
     * @param array|mixed $order
     * @throws LocalizedException
     */
    protected function validateOrderForRefund($order)
    {
        if (!$order->canCreditmemo()) {
            throw new LocalizedException(__('Order %1 cannot be refunded', $order->getIncrementId()));
        }

        if (!$order->hasInvoices()) {
            throw new LocalizedException(__('No invoice found for order %1', $order->getIncrementId()));
        }
    }

    /**
     * Create credit memo
     *
     * @param array|mixed $order
     * @param array $items
     * @param float|null $amount
     * @param string|null $comment
     * @return \Magento\Sales\Model\Order\Creditmemo
     * @throws LocalizedException
     */
    protected function createCreditMemo($order, array $items = [], $amount = null, $comment = null)
    {
        $invoice = $order->getInvoiceCollection()->getLastItem();
        if (!$invoice->getId()) {
            throw new LocalizedException(__('No valid invoice found for order %1', $order->getIncrementId()));
        }

        $creditmemo = $this->creditmemoFactory->createByOrder($order, [
            'qtys' => $this->prepareItemQtys($order, $items)
        ]);

        $creditmemo->setInvoice($invoice);

        if ($amount !== null) {
            $creditmemo->setBaseGrandTotal($amount);
            $creditmemo->setGrandTotal($amount);
        }

        if ($comment) {
            $creditmemo->addComment($comment, false, true);
        }

        return $creditmemo;
    }

    /**
     * Prepare item quantities for refund
     *
     * @param Order $order
     * @param array $items
     * @return array
     */
    protected function prepareItemQtys(Order $order, array $items)
    {
        $qtys = [];
        foreach ($order->getAllItems() as $orderItem) {
            if (isset($items[$orderItem->getId()])) {
                $qtys[$orderItem->getId()] = $items[$orderItem->getId()];
            }
        }
        return $qtys;
    }
}
