<?php
/**
 * Vendor Return Request Module
 *
 * @author    Abhimanyu Kumar Gupta <abhimanyukumargupta@gmail.com>
 * @link      https://www.linkedin.com/in/aaabhimanyu/
 */
namespace Vendor\ReturnRequest\Ui\DataProvider\Request;

use Vendor\ReturnRequest\Model\ResourceModel\Request\CollectionFactory;
use Magento\Ui\DataProvider\AbstractDataProvider;

class DataProvider extends AbstractDataProvider
{
    /**
     * @var array
     */
    protected $addFieldStrategies;

    /**
     * @var array
     */
    protected $addFilterStrategies;

    /**
     * DataProvider constructor.
     * @param string $name
     * @param string $primaryFieldName
     * @param string $requestFieldName
     * @param CollectionFactory $collectionFactory
     * @param array $addFieldStrategies
     * @param array $addFilterStrategies
     * @param array $meta
     * @param array $data
     */
    public function __construct(
        string $name,
        string $primaryFieldName,
        string $requestFieldName,
        CollectionFactory $collectionFactory,
        array $addFieldStrategies = [],
        array $addFilterStrategies = [],
        array $meta = [],
        array $data = []
    ) {
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
        $this->collection = $collectionFactory->create();
        $this->addFieldStrategies = $addFieldStrategies;
        $this->addFilterStrategies = $addFilterStrategies;
    }

    /**
     * Get data
     *
     * @return array
     */
    public function getData()
    {
        if (!$this->getCollection()->isLoaded()) {
            $this->getCollection()->load();
        }
        $items = $this->getCollection()->getData();
        return [
            'totalRecords' => $this->getCollection()->getSize(),
            'items' => array_values($items),
        ];
    }

    /**
     * Add field strategy
     *
     * @param string $field
     * @param string $strategy
     * @return void
     */
    public function addFieldStrategy($field, $strategy)
    {
        $this->addFieldStrategies[$field] = $strategy;
    }

    /**
     * Add filter strategy
     *
     * @param string $filter
     * @param string $strategy
     * @return void
     */
    public function addFilterStrategy($filter, $strategy)
    {
        $this->addFilterStrategies[$filter] = $strategy;
    }
}
