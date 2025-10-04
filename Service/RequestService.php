<?php
/**
 * Vendor Return Request Module
 *
 * @author    Abhimanyu Kumar Gupta <abhimanyukumargupta@gmail.com>
 * @link      https://www.linkedin.com/in/aaabhimanyu/
 */
namespace Vendor\ReturnRequest\Service;

use Vendor\ReturnRequest\Model\RequestFactory;
use Vendor\ReturnRequest\Model\ResourceModel\Request as RequestResourceModel;
use Vendor\ReturnRequest\Model\ResourceModel\Request\CollectionFactory as RequestCollectionFactory;
use Vendor\ReturnRequest\Service\HistoryService;
use Vendor\ReturnRequest\Model\Source\Status;

/**
 * Class RequestService
 * @package Vendor\ReturnRequest\Service
 */
class RequestService
{
    public const RETURN_ID   = 'entity_id';
    public const ORDER_ID    = 'order_id';
    public const REASON      = 'reason';
    public const DESCRIPTION = 'description';
    public const STATUS      = 'status';
    public const IMAGE       = 'image';
    public const CREATED_AT  = 'created_at';

    /**
     * @var RequestFactory
     */
    protected $requestFactory;

    /**
     * @var RequestResourceModel
     */
    protected $requestResource;

    /**
     * @var RequestCollectionFactory
     */
    protected $requestCollectionFactory;
    /**
     * @var HistoryService
     */
    protected $historyService;

    /**
     * ReturnService constructor.
     * @param RequestFactory $requestFactory
     * @param RequestResourceModel $requestResource
     * @param RequestCollectionFactory $requestCollectionFactory
     * @param HistoryService $historyService
     */
    public function __construct(
        RequestFactory $requestFactory,
        RequestResourceModel $requestResource,
        RequestCollectionFactory $requestCollectionFactory,
        HistoryService $historyService
    ) {
        $this->requestFactory = $requestFactory;
        $this->requestResource = $requestResource;
        $this->requestCollectionFactory = $requestCollectionFactory;
        $this->historyService = $historyService;
    }

    /**
     * Get return request by ID
     * @param int $returnId
     * @return \Vendor\ReturnRequest\Model\Request
     */
    public function getById($returnId)
    {
        $request = $this->requestFactory->create();
        $this->requestResource->load($request, $returnId);
        return $request;
    }

    /**
     * Get all return requests
     * @return \Vendor\ReturnRequest\Model\ResourceModel\Request\Collection
     */
    public function getAllReturns()
    {
        return $this->requestCollectionFactory->create();
    }

    /**
     * Get returns by order ID
     * @param int $orderId
     * @return \Vendor\ReturnRequest\Model\ResourceModel\Request\Collection
     */
    public function getByOrderId($orderId)
    {
        return $this->requestCollectionFactory->create()
            ->addFieldToFilter(self::ORDER_ID, $orderId);
    }

    /**
     * Get returns by status
     * @param string $status
     * @return \Vendor\ReturnRequest\Model\ResourceModel\Request\Collection
     */
    public function getByStatus($status)
    {
        return $this->requestCollectionFactory->create()
            ->addFieldToFilter(self::STATUS, $status);
    }

    /**
     * Save return request
     * @param array $data
     * @return \Vendor\ReturnRequest\Model\Request
     * @throws \Exception
     */
    public function saveReturnRequest(array $data)
    {
        $request = $this->requestFactory->create();
        $request->setData($data);
        $this->requestResource->save($request);
        //history Update
        $insertedId = $request->getId();
        $comment = 'Order Return Requested By Customer';
        $this->historyService->addHistory($insertedId, Status::STATUS_NEW, $comment);
        return $request;
    }

    /**
     * Delete return request
     * @param int $returnId
     * @return bool
     * @throws \Exception
     */
    public function deleteReturnRequest($returnId)
    {
        $request = $this->requestFactory->create();
        $this->requestResource->load($request, $returnId);
        if ($request->getId()) {
            $this->requestResource->delete($request);
            return true;
        }
        return false;
    }

    /**
     * Update return status and add history
     *
     * @param int $returnId
     * @param string $status
     * @return bool
     * @throws \Exception
     */
    public function updateStatus($returnId, $status)
    {
        $request = $this->requestFactory->create();
        $this->requestResource->load($request, $returnId);

        if (!$request->getId()) {
            return false;
        }

        // Normalize status to lowercase (optional)
        $status = strtolower($status);
        $allowedStatuses = [Status::STATUS_NEW, Status::STATUS_APPROVED, Status::STATUS_REJECTED];

        if (!in_array($status, $allowedStatuses)) {
            throw new \InvalidArgumentException(__('Invalid status provided.'));
        }

        $request->setStatus($status);
        $this->requestResource->save($request);

        // History Comment
        switch ($status) {
            case Status::STATUS_APPROVED:
                $comment = __('Approved by Admin');
                break;
            case Status::STATUS_REJECTED:
                $comment = __('Rejected by Admin');
                break;
            default:
                $comment = __('Order Return Requested by Customer');
                break;
        }

        // Add to history
        $this->historyService->addHistory(
            $request->getId(),
            $status,
            $comment
        );

        return true;
    }

}
