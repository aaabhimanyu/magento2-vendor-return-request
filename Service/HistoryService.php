<?php
/**
 * Vendor Return Request Module
 *
 * @author    Abhimanyu Kumar Gupta <abhimanyukumargupta@gmail.com>
 * @link      https://www.linkedin.com/in/aaabhimanyu/
 */
namespace Vendor\ReturnRequest\Service;

use Vendor\ReturnRequest\Model\StatusHistoryFactory;
use Vendor\ReturnRequest\Model\ResourceModel\StatusHistory as StatusHistoryResourceModel;
use Vendor\ReturnRequest\Model\ResourceModel\StatusHistory\CollectionFactory as StatusHistoryCollectionFactory;


/**
 * Class HistoryService
 * @package Vendor\ReturnRequest\Service
 */
class HistoryService
{
    public const HISTORY_ID = 'history_id';
    public const REQUEST_ID = 'request_id';
    public const STATUS = 'status';
    public const COMMENT = 'comment';
    public const CREATED_AT = 'created_at';

    /**
     * @var StatusHistoryFactory
     */
    protected $statusHistoryFactory;

    /**
     * @var StatusHistoryResourceModel
     */
    protected $statusHistoryResource;

    /**
     * @var StatusHistoryCollectionFactory
     */
    protected $statusHistoryCollectionFactory;

    /**
     * HistoryService constructor.
     * @param StatusHistoryFactory $statusHistoryFactory
     * @param StatusHistoryResourceModel $statusHistoryResource
     * @param StatusHistoryCollectionFactory $statusHistoryCollectionFactory
     */
    public function __construct(
        StatusHistoryFactory $statusHistoryFactory,
        StatusHistoryResourceModel $statusHistoryResource,
        StatusHistoryCollectionFactory $statusHistoryCollectionFactory
    ) {
        $this->statusHistoryFactory = $statusHistoryFactory;
        $this->statusHistoryResource = $statusHistoryResource;
        $this->statusHistoryCollectionFactory = $statusHistoryCollectionFactory;
    }

    /**
     * Get history record by ID
     * @param int $historyId
     * @return \Vendor\ReturnRequest\Model\StatusHistory
     */
    public function getById($historyId)
    {
        $history = $this->statusHistoryFactory->create();
        $this->statusHistoryResource->load($history, $historyId);
        return $history;
    }

    /**
     * Get all history records
     * @return \Vendor\ReturnRequest\Model\ResourceModel\StatusHistory\Collection
     */
    public function getAllHistory()
    {
        return $this->statusHistoryCollectionFactory->create();
    }

    /**
     * Get history by request ID
     * @param int $requestId
     * @return \Vendor\ReturnRequest\Model\ResourceModel\StatusHistory\Collection
     */
    public function getByRequestId($requestId)
    {
        return $this->statusHistoryCollectionFactory->create()
            ->addFieldToFilter(self::REQUEST_ID, $requestId)
            ->setOrder(self::CREATED_AT, 'ASC');
    }

    /**
     * Get history by status
     * @param string $status
     * @return \Vendor\ReturnRequest\Model\ResourceModel\StatusHistory\Collection
     */
    public function getByStatus($status)
    {
        return $this->statusHistoryCollectionFactory->create()
            ->addFieldToFilter(self::STATUS, $status);
    }

    /**
     * Add history record
     * @param int $requestId
     * @param string $status
     * @param string|null $comment
     * @return \Vendor\ReturnRequest\Model\StatusHistory
     * @throws \Exception
     */
    public function addHistory($requestId, $status, $comment = null)
    {
        $history = $this->statusHistoryFactory->create();
        $history->setData([
            self::REQUEST_ID => $requestId,
            self::STATUS => $status,
            self::COMMENT => $comment
        ]);
        $this->statusHistoryResource->save($history);
        return $history;
    }

    /**
     * Delete history record
     * @param int $historyId
     * @return bool
     * @throws \Exception
     */
    public function deleteHistory($historyId)
    {
        $history = $this->statusHistoryFactory->create();
        $this->statusHistoryResource->load($history, $historyId);
        if ($history->getId()) {
            $this->statusHistoryResource->delete($history);
            return true;
        }
        return false;
    }

    /**
     * Get last status for a request
     * @param int $requestId
     * @return string|null
     */
    public function getLastStatus($requestId)
    {
        $history = $this->statusHistoryCollectionFactory->create()
            ->addFieldToFilter(self::REQUEST_ID, $requestId)
            ->setOrder(self::CREATED_AT, 'DESC')
            ->setPageSize(1)
            ->getFirstItem();

        return $history->getStatus();
    }


    /**
     * Build HTML table for return history entries with Serial No.
     *
     * @param array $historyData
     * @return string
     */
    public function buildHtmlHistoryMessage(array $historyData)
    {
        $html = '<table class="admin__table-secondary" style="width:100%; border-collapse: collapse;">';
        $html .= '<thead><tr>';
        $html .= $this->buildHeaderCell('S.No');
        $html .= $this->buildHeaderCell('Status');
        $html .= $this->buildHeaderCell('Comment');
        $html .= $this->buildHeaderCell('Date');
        $html .= '</tr></thead><tbody>';

        $serialNo = 1;
        foreach ($historyData as $entry) {
            $html .= '<tr>';
            $html .= $this->buildBodyCell($serialNo++);
            $html .= $this->buildBodyCell(ucfirst($entry['status']));
            $html .= $this->buildBodyCell($entry['comment']);
            $html .= $this->buildBodyCell(date('n/j/y, g:i A', strtotime($entry['created_at'])));
            $html .= '</tr>';
        }

        $html .= '</tbody></table>';

        return $html;
    }

    /**
     * @param $label
     * @return string
     */
    protected function buildHeaderCell($label)
    {
        return '<th style="padding: 10px; text-align: left; border-bottom: 2px solid #d6d6d6;">' . __($label) . '</th>';
    }

    /**
     * @param $value
     * @return string
     */
    protected function buildBodyCell($value)
    {
        return '<td style="padding: 10px; border-bottom: 1px solid #ddd;">' . $value . '</td>';
    }


}
