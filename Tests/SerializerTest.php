<?php

namespace PM\PlentyMarketsBundle\Tests;

use DateTime;
use PHPUnit\Framework\TestCase;
use PM\PlentyMarketsBundle\Component\Model\Item\ItemVariationSku;
use PM\PlentyMarketsBundle\Component\Model\Order\Order;
use PM\PlentyMarketsBundle\Component\Model\Order\OrderAmount;
use PM\PlentyMarketsBundle\Component\Model\Order\OrderItem;
use PM\PlentyMarketsBundle\Component\Model\Warehouses\LocationStock;
use PM\PlentyMarketsBundle\Component\Response\ItemsResponse;
use PM\PlentyMarketsBundle\Tests\Support\Serializers;

/**
 * What plentymarkets sends is not always what the models declare. JMS took it leniently, and
 * so does the serializer since #58: the golden master tests read ideal answers, these the
 * others.
 */
final class SerializerTest extends TestCase
{
    public function testNumbersAndFlagsAreConvertedToTheDeclaredType(): void
    {
        $order = $this->read('{"id":"2170042","statusId":7,"plentyId":9948.0,"ownerId":"12"}', Order::class);

        self::assertSame(2170042, $order->getId(), 'A string of digits for an int.');
        self::assertSame(7.0, $order->getStatusId(), 'An int for a float.');
        self::assertSame(9948, $order->getPlentyId(), 'A whole float for an int.');
    }

    /**
     * PHP only warns about lost decimals ("Implicit conversion from float 9.5 to int loses
     * precision"), but Symfony's ErrorHandler turns that into an ErrorException and the whole
     * answer fails. JMS cut them off, and so does the serializer now, without the notice.
     */
    public function testAFloatWithDecimalsForAnIntIsCutOffWithoutANotice(): void
    {
        set_error_handler(static function (int $level, string $message): never {
            throw new \ErrorException($message, 0, $level);
        });

        try {
            $item = $this->read('{"warehouseId":9.5}', OrderItem::class);
        } finally {
            restore_error_handler();
        }

        self::assertSame(9, $item->getWarehouseId());
    }

    /** The fields plentymarkets documents as number (OpenAPI spec) keep their decimals. */
    public function testDecimalsWherePlentymarketsSendsThemAreKept(): void
    {
        $sku = $this->read('{"id":1,"variationId":2,"marketId":102.01,"accountId":0,"sku":"A"}', ItemVariationSku::class);
        $item = $this->read('{"quantity":9.5,"vatRate":7.7}', OrderItem::class);

        self::assertSame(102.01, $sku->getMarketId(), 'A sub-referrer.');
        self::assertSame([9.5, 7.7], [$item->getQuantity(), $item->getVatRate()]);
    }

    public function testANullWherePlentymarketsMeansNothingLeavesTheDefault(): void
    {
        $page = $this->read('{"page":1,"isLastPage":true,"entries":null}', ItemsResponse::class);
        $item = $this->read('{"id":null,"orderId":2170042,"amounts":null}', OrderItem::class);

        self::assertSame([], $page->getEntries(), 'Not a TypeError for the array.');
        self::assertSame(2170042, $item->getOrderId());
        self::assertSame([], $item->getAmounts());
    }

    public function testFieldsTheModelDoesNotKnowAreLeftOut(): void
    {
        $order = $this->read('{"id":1,"somethingNew":{"a":1},"_internal":true}', Order::class);

        self::assertSame(1, $order->getId());
    }

    public function testAFieldOfAParentClassIsReadWithItsType(): void
    {
        $amount = $this->read('{"currency":"EUR","exchangeRate":1,"isSystemCurrency":1,"netTotal":"10.5"}', OrderAmount::class);

        self::assertSame(['EUR', 1.0, true, 10.5], [$amount->getCurrency(), $amount->getExchangeRate(), $amount->isIsSystemCurrency(), $amount->getNetTotal()]);
    }

    public function testADateInTheFormatOfItsFieldAndWithoutOne(): void
    {
        $stock = $this->read('{"last_update":"2026-03-02 10:14:00","storage_location":3}', LocationStock::class);
        $order = $this->read('{"createdAt":"2026-03-02T10:14:00+01:00","updatedAt":"-0001-11-30T00:00:00+01:00"}', Order::class);

        self::assertInstanceOf(DateTime::class, $stock->getLastUpdate());
        self::assertSame('2026-03-02 10:14:00 UTC', $stock->getLastUpdate()->format('Y-m-d H:i:s e'));
        self::assertSame(3, $stock->getStorageLocation(), 'Under its serialized name.');
        self::assertSame('2026-03-02T10:14:00+01:00', $order->getCreatedAt()->format(DATE_ATOM));
        self::assertSame('-0001-11-30', $order->getUpdatedAt()->format('Y-m-d'), 'plentymarkets\' zero date.');
    }

    /** Symfony 8.2 rejects dates that do not exist; the zero date of plentymarkets means "no date". */
    public function testTheZeroDateIsReadInBothFormats(): void
    {
        $order = $this->read('{"id":1,"updatedAt":"0000-00-00T00:00:00+01:00"}', Order::class);
        $stock = $this->read('{"last_update":"0000-00-00 00:00:00"}', LocationStock::class);

        self::assertSame(1, $order->getId());
        self::assertSame('-0001-11-30', $order->getUpdatedAt()->format('Y-m-d'));
        self::assertSame('-0001-11-30', $stock->getLastUpdate()->format('Y-m-d'));
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function read(string $json, string $class): object
    {
        return Serializers::bundle()->deserialize($json, $class, 'json');
    }
}
