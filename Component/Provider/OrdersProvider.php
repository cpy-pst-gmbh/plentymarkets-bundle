<?php

namespace PM\PlentyMarketsBundle\Component\Provider;

use DateTimeInterface;
use Exception;
use GuzzleHttp\RequestOptions;
use PM\PlentyMarketsBundle\Component\Model\Order\Order;
use PM\PlentyMarketsBundle\Component\Model\Order\OrderDateType;
use PM\PlentyMarketsBundle\Component\Model\Order\OrderItem;
use PM\PlentyMarketsBundle\Component\Model\Order\OrderPropertyType;
use PM\PlentyMarketsBundle\Component\Model\Order\OrderReferrer;
use PM\PlentyMarketsBundle\Component\Model\Order\OrderShippingPackage;
use PM\PlentyMarketsBundle\Component\Model\Order\OrderShippingPreset;
use PM\PlentyMarketsBundle\Component\Model\Order\ShippingCountry;
use PM\PlentyMarketsBundle\Component\Model\Order\StatusHistoryEntry;
use PM\PlentyMarketsBundle\Component\Response\OrderResponse;
use PM\PlentyMarketsBundle\Component\RestfulUrl;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;
use Throwable;


class OrdersProvider extends BaseProvider
{

    public function findUpdatedAtFrom(DateTimeInterface $updatedAt, int $page = 1, ?array $with = null): Throwable|OrderResponse
    {
        $options = [
            'query' => [
                'updatedAtFrom' => $updatedAt->format('c'),
                'itemsPerPage' => 250,
                'page' => $page,
                'sortBy' => 'id',
                'sortOrder' => 'asc',
            ],
        ];

        if (null !== $with) {
            $options['query']['with'] = $with;
        }

        $response = $this->getResponse(Request::METHOD_GET, RestfulUrl::ORDERS, $options);
        if ($response instanceof Throwable) {
            return $response;
        }

        $body = $this->getBodyContentsWithFixedDate($response);
        $data = $this->getService()->getSerializer()->deserialize($body, OrderResponse::class, 'json');

        return $data;
    }

    /**
     * One page of orders, filters such as statusFrom or outgoingItemsBookedAtFrom go in $query.
     */
    public function getOrdersPage(int $page = 1, array $query = []): OrderResponse|Throwable
    {
        $response = $this->getResponse(
            Request::METHOD_GET,
            RestfulUrl::ORDERS,
            [
                'query' => array_merge(
                    [
                        'page' => $page,
                    ],
                    $query,
                    // The page of the argument, whatever $query says (#60).
                    ['page' => $page]
                ),
            ]
        );

        if ($response instanceof Throwable) {
            return $response;
        }

        return $this->getService()->getSerializer()->deserialize($this->getBodyContentsWithFixedDate($response), OrderResponse::class, 'json');
    }

    /**
     * ZIP with the documents of an order as binary string, $type being e.g. invoice.
     */
    public function getDocumentsArchive(int $orderId, string $type): string|Throwable
    {
        $response = $this->getResponse(Request::METHOD_GET, sprintf(RestfulUrl::ORDER_DOCUMENTS_DOWNLOAD, $orderId, $type));

        if ($response instanceof Throwable) {
            return $response;
        }

        return $response->getBody()->getContents();
    }

    public function getByExternalOrderId(string $externalOrderId, ?array $with = null): null|Throwable|Order
    {
        $query = [
            'externalOrderId' => $externalOrderId,
        ];
        if (null !== $with) {
            $query['with'] = $with;
        }


        $response = $this->getResponse(Request::METHOD_GET, RestfulUrl::ORDERS, [
            RequestOptions::QUERY => $query,
        ]);

        if ($response instanceof Throwable) {
            return $response;
        }

        $body = $this->getBodyContentsWithFixedDate($response);

        try {
            /** @var OrderResponse $orderResponse */
            $orderResponse = $this->getService()->getSerializer()->deserialize($body, OrderResponse::class, 'json');
        } catch (Throwable $throwable) {
            return $throwable;
        }

        if (0 === $orderResponse->getTotalsCount()) {
            return new RuntimeException(sprintf('Found no orders for externalOrderId "%s"', $externalOrderId));
        }

        if (1 < $orderResponse->getTotalsCount()) {
            return new RuntimeException(sprintf('Found %d orders for externalOrderId "%s"', $orderResponse->getTotalsCount(), $externalOrderId));
        }

        return $orderResponse->getEntries()[0];
    }

    public function getById(int $orderId, array $query = []): Throwable|Order
    {
        $response = $this->getResponse(Request::METHOD_GET, sprintf(RestfulUrl::ORDER, $orderId), [RequestOptions::QUERY => $query]);

        if ($response instanceof Throwable) {
            return $response;
        }

        $body = $this->getBodyContentsWithFixedDate($response);

        try {
            return $this->getService()->getSerializer()->deserialize($body, Order::class, 'json');
        } catch (Throwable $throwable) {
            return $throwable;
        }
    }

    /**
     * Creates a credit note from a parent order. plentymarkets takes addresses, prices and taxes
     * from the parent order, only the quantity per order item is given.
     *
     * @param array<int, float|int> $quantities quantity per order item id of the parent order
     */
    public function postCreditNote(int $orderId, array $quantities, ?float $statusId = null, ?int $ownerId = null): Throwable|Order
    {
        $body = [
            'quantities' => array_map(
                static fn (int $orderItemId, float|int $quantity): array => ['orderItemId' => $orderItemId, 'quantity' => $quantity],
                array_keys($quantities),
                array_values($quantities),
            ),
        ];
        if (null !== $statusId) {
            $body['statusId'] = $statusId;
        }
        if (null !== $ownerId) {
            $body['ownerId'] = $ownerId;
        }

        $response = $this->getResponse(Request::METHOD_POST, sprintf(RestfulUrl::ORDER_CREDIT_NOTES, $orderId), [RequestOptions::JSON => $body]);

        if ($response instanceof Throwable) {
            return $response;
        }

        try {
            return $this->getService()->getSerializer()->deserialize($this->getBodyContentsWithFixedDate($response), Order::class, 'json');
        } catch (Throwable $throwable) {
            return $throwable;
        }
    }

    public function getByIdWithAddresses(int $orderId): Throwable|Order
    {
        return $this->getById(
            $orderId,
            [
                'with' => ['addresses'],
            ]
        );
    }

    /**
     * @param string|null $with "labelBase64" adds the shipping label (PDF) of each package that has
     *                          one (labelPath), "items" the packed items
     *
     * @return OrderShippingPackage[]|Throwable
     */
    public function getShippingPackages($orderId, ?string $with = null): array|Throwable
    {
        $response = $this->getResponse(
            Request::METHOD_GET,
            sprintf(RestfulUrl::ORDER_SHIPPING_PACKAGES, $orderId),
            null === $with ? [] : ['query' => ['with' => $with]],
        );
        if ($response instanceof Throwable) {
            return $response;
        }

        return $this->getService()->getSerializer()->deserialize(
            $response->getBody()->getContents(),
            OrderShippingPackage::class.'[]',
            'json'
        );
    }

    public function getStatusHistory($orderId): array|Throwable
    {
        $response = $this->getResponse(Request::METHOD_GET, sprintf(RestfulUrl::ORDER_STATUS_HISTORY, $orderId));
        if ($response instanceof Throwable) {
            return $response;
        }

        return $this->getService()->getSerializer()->deserialize(
            $response->getBody()->getContents(),
            StatusHistoryEntry::class.'[]',
            'json'
        );
    }

    /**
     * Get Item By Id
     *
     * @param int $orderId
     * @param int $itemId
     *
     * @return Throwable|null|OrderItem
     * @throws Throwable
     */
    public function getItemById($orderId, $itemId)
    {
        $order = $this->getById($orderId);
        if ($order instanceof Exception) {
            return $order;
        }

        foreach ($order->getOrderItems() as $item) {
            if ($item->getId() === $itemId) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Get Property Type By Id
     *
     * @param int $propertyId
     *
     * @return array|Throwable|object|OrderPropertyType
     * @throws Throwable
     */
    public function getPropertyTypeById($propertyId)
    {
        $response = $this->getResponse(Request::METHOD_GET, sprintf(RestfulUrl::ORDER_PROPERTY_TYPE, $propertyId));

        if ($response instanceof Exception) {
            return $response;
        }

        return $this->getService()->getSerializer()->deserialize($response->getBody()->getContents(), OrderPropertyType::class, 'json');
    }

    public function getShippingPresets(?string $with = null): array|Throwable
    {
        $options = [];
        if (null !== $with) {
            $options['query'] = ['with' => $with];
        }

        $response = $this->getResponse(Request::METHOD_GET, RestfulUrl::ORDER_SHIPPING_PRESETS, $options);
        if ($response instanceof Exception) {
            return $response;
        }

        return $this->getService()->getSerializer()->deserialize(
            $response->getBody()->getContents(),
            OrderShippingPreset::class.'[]',
            'json'
        );
    }

    /**
     * All countries of plentymarkets with their ISO codes; the IDs are those of
     * countryId and producingCountryId everywhere else.
     *
     * @return list<ShippingCountry>|Throwable
     */
    public function getShippingCountries(): array|Throwable
    {
        $response = $this->getResponse(Request::METHOD_GET, RestfulUrl::ORDER_SHIPPING_COUNTRIES);
        if ($response instanceof Throwable) {
            return $response;
        }

        return $this->getService()->getSerializer()->deserialize($response->getBody()->getContents(), ShippingCountry::class.'[]', 'json');
    }

    /**
     * Get Referrers
     *
     * @return Exception|OrderReferrer[]
     */
    public function getReferrers()
    {
        $response = $this->getResponse(Request::METHOD_GET, RestfulUrl::ORDER_REFERRERS);
        if ($response instanceof Exception) {
            return $response;
        }

        return $this->getService()->getSerializer()->deserialize(
            $response->getBody()->getContents(),
            OrderReferrer::class.'[]',
            'json'
        );
    }

    /**
     * Get Date Types
     *
     * @return array|Exception|OrderDateType[]
     */
    public function getDateTypes()
    {
        $response = $this->getResponse(Request::METHOD_GET, RestfulUrl::ORDER_DATE_TYPES);
        if ($response instanceof Exception) {
            return $response;
        }

        return $this->getService()->getSerializer()->deserialize(
            $response->getBody()->getContents(),
            OrderDateType::class.'[]',
            'json'
        );
    }

    public function postComment(int $orderId, string $comment): bool|Throwable
    {
        $response = $this->getResponse(
            Request::METHOD_PUT,
            RestfulUrl::COMMENTS,
            [
                RequestOptions::JSON => [
                    'referenceType' => 'order',
                    'referenceValue' => $orderId,
                    'text' => $comment,
                    'userId' => $_ENV['APP_PLENTY_USER_ID'],
                    'isVisibleForContact' => false,
                ],
            ]
        );

        if ($response instanceof Throwable) {
            return $response;
        }

        return true;
    }

    /**
     * Put property value
     *
     * @param int $orderId
     * @param int $propertyId
     * @param string $value
     *
     * @return bool|Exception
     */
    public function putProperty($orderId, $propertyId, $value)
    {
        $response = $this->getResponse(
            Request::METHOD_PUT,
            sprintf(RestfulUrl::ORDER_PROPERTY, $orderId, $propertyId),
            [
                RequestOptions::JSON => [
                    'typeId' => $propertyId,
                    'value' => $value,
                ],
            ]
        );

        if ($response instanceof Exception) {
            return $response;
        }

        return true;
    }

    /**
     * Put Warehouse ID for Order Item
     *
     *
     * @return bool|Exception|mixed
     */
    public function putItemWarehouse(int $orderId, int $orderItemId, int $warehouseApiId)
    {
        $response = $this->getResponse(
            Request::METHOD_PUT,
            sprintf(RestfulUrl::ORDER, $orderId),
            [
                RequestOptions::JSON => [
                    'orderItems' => [
                        [
                            'id' => $orderItemId,
                            'warehouseId' => $warehouseApiId,
                        ],
                    ],
                ],
            ]
        );

        if ($response instanceof Exception) {
            return $response;
        }

        return true;
    }
}