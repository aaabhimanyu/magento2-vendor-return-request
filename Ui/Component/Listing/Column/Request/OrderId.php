<?php
/**
 * Vendor Return Request Module
 *
 * @author    Abhimanyu Kumar Gupta <abhimanyukumargupta@gmail.com>
 * @link      https://www.linkedin.com/in/aaabhimanyu/
 */
namespace Vendor\ReturnRequest\Ui\Component\Listing\Column\Request;

use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;
use Vendor\ReturnRequest\Service\RequestService;

/**
 * Class OrderId
 */
class OrderId extends Column
{
    /**
     * @var UrlInterface
     */
    public $urlBuilder;
    /**
     * @var \Magento\Sales\Model\OrderRepository
     */
    public $orderRepository;
    /**
     * @var \Magento\Framework\Api\SearchCriteriaBuilder
     */
    public $searchCriteriaBuilder;
    /**
     * string
     */
    public const URL_PATH_EDIT = 'sales/order/view';

    /**
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param UrlInterface $urlBuilder
     * @param \Magento\Sales\Model\OrderRepository $orderRepository
     * @param \Magento\Framework\Api\SearchCriteriaBuilder $searchCriteriaBuilder
     * @param array $components
     * @param array $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        UrlInterface $urlBuilder,
        \Magento\Sales\Model\OrderRepository $orderRepository,
        \Magento\Framework\Api\SearchCriteriaBuilder $searchCriteriaBuilder,
        $components = [],
        $data = []
    ) {
        $this->urlBuilder = $urlBuilder;
        parent::__construct($context, $uiComponentFactory, $components, $data);
        $this->orderRepository = $orderRepository;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
    }

    /**
     * Prepare Data Source
     *
     * @param array $dataSource
     *
     * @return array
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function prepareDataSource(array $dataSource)
    {
        if (isset($dataSource['data']['items'])) {
            $fieldName = RequestService::ORDER_ID;
            foreach ($dataSource['data']['items'] as &$item) {
                if (isset($item[$fieldName])) {
                    $searchCriteria = $this->searchCriteriaBuilder
                        ->addFilter('increment_id', $item[$fieldName], 'eq')->create();
                    $orderList = $this->orderRepository->getList($searchCriteria)->getFirstItem();
                    $url = $this->urlBuilder->getUrl(
                        self::URL_PATH_EDIT,
                        [
                            'order_id' => $orderList['entity_id']
                        ]
                    );

                    $html = "<a href='" . $url . "' target='_blank'>";
                    $html .= $item[$fieldName];
                    $html .= "</a>";
                    $item[$fieldName . '_html'] = $html;
                }
            }
        }
        return $dataSource;
    }
}
