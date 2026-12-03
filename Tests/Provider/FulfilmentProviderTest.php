<?php

namespace PM\PlentyMarketsBundle\Tests\Provider;

use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PM\PlentyMarketsBundle\Component\Model\Fulfilment\Picklist;
use PM\PlentyMarketsBundle\Component\Response\PicklistsResponse;
use Throwable;

/** A picklist of the fulfilment, read with the fix for plentymarkets' zero date. */
final class FulfilmentProviderTest extends ProviderTestCase
{
    public function testAPicklistIsFetchedByItsId(): void
    {
        $this->respond(self::fixture('Model/Fulfilment/Picklist'));

        $picklist = $this->service->fulfilment($this->config())->getById(42);

        $this->assertRequestCount(1);
        $this->assertRequest('GET', '/rest/fulfillment/picklist/42', []);
        self::assertInstanceOf(Picklist::class, $picklist);
        self::assertSame(1146, $picklist->getId());
        self::assertSame('value-152', $picklist->getProcessState());
        self::assertSame('2026-03-08T10:27:00+01:00', $picklist->getCreatedAt()->format(DATE_ATOM));
    }

    public function testTheOrderIdsOfAPicklistAreIntegers(): void
    {
        $answer = self::fixture('Model/Fulfilment/Picklist');
        $answer['filterOptions']['orderIds'] = ['101', '102'];
        $this->respond($answer);

        $picklist = $this->service->fulfilment($this->config())->getById(42);

        self::assertInstanceOf(Picklist::class, $picklist);
        self::assertSame([101, 102], $picklist->getFilterOptions()->getOrderIds(), 'plentymarkets sends them as strings, OrdersProvider::getById() takes an int.');
    }

    public function testAPicklistWithoutOrdersHasNoOrderIds(): void
    {
        $answer = self::fixture('Model/Fulfilment/Picklist');
        $answer['filterOptions']['orderIds'] = [];
        $this->respond($answer);

        $picklist = $this->service->fulfilment($this->config())->getById(42);

        self::assertInstanceOf(Picklist::class, $picklist);
        self::assertSame([], $picklist->getFilterOptions()->getOrderIds());
    }

    public function testTheZeroDateOfAPicklistIsReadAsTheYearZero(): void
    {
        $answer = self::fixture('Model/Fulfilment/Picklist');
        $answer['processDate'] = '-0001-11-30T00:00:00+01:00';
        $answer['doneDate'] = '-0001-11-30T00:00:00+00:53';
        $this->respond($answer);

        $picklist = $this->service->fulfilment($this->config())->getById(42);

        self::assertInstanceOf(Picklist::class, $picklist);
        self::assertSame('-0001-11-30T00:00:00+01:00', $picklist->getProcessDate()->format(DATE_ATOM), 'PHP reads 0000-00-00 as 30 November of the year -1.');
        self::assertSame('-0001-11-30T00:00:00+01:00', $picklist->getDoneDate()->format(DATE_ATOM));
    }

    public function testAnErrorAnswerIsReturned(): void
    {
        $error = ClientException::create(new Request('GET', 'fulfillment/picklist/42'), new Response(404, [], '{"error":"not found"}'));
        $this->respond($error);

        self::assertSame($error, $this->service->fulfilment($this->config())->getById(42));
    }

    public function testAnAnswerThatCannotBeReadIsReturnedAsTheError(): void
    {
        $this->respond('this is no JSON');

        $result = $this->service->fulfilment($this->config())->getById(42);

        self::assertInstanceOf(Throwable::class, $result);
        self::assertNotInstanceOf(Picklist::class, $result);
    }

    /** As plenty answered on 03.12.2026: order IDs as strings, the newest on the last page. */
    public function testAPageOfPicklistsIsReadAsPlentySendsIt(): void
    {
        $this->respond('{"page":1796,"totalsCount":179580,"isLastPage":true,"lastPageNumber":1796,"firstOnPage":179501,"lastOnPage":179580,"itemsPerPage":100,"entries":[{"id":179579,"createdAt":"2026-12-03T08:09:42+01:00","processDate":null,"doneDate":null,"ownerId":386,"processUserId":0,"processState":"open","webstoreId":-1,"warehouseId":0,"comment":"","filterOptions":{"orderIds":["2178525","2178530"],"isCalledFromProcesses":true,"orderBy":["ranking","itemNo"],"orderByType":["asc","asc"]}},{"id":179580,"createdAt":"2026-12-03T08:10:01+01:00","processDate":"-0001-11-30T00:00:00+01:00","doneDate":"2026-12-03T09:00:00+01:00","ownerId":386,"processUserId":406,"processState":"done","filterOptions":{"orderIds":[2178600]}}]}');

        $result = $this->service->fulfilment($this->config())->getPicklistsPage(1796);

        $this->assertRequestCount(1);
        $this->assertRequest('GET', '/rest/fulfillment/picklist', ['page' => '1796', 'itemsPerPage' => '100']);
        self::assertInstanceOf(PicklistsResponse::class, $result);
        self::assertSame([1796, 179580, true], [$result->getLastPageNumber(), $result->getTotalsCount(), $result->isIsLastPage()]);
        self::assertContainsOnlyInstancesOf(Picklist::class, $result->getEntries());
        self::assertSame(
            [[179579, 'open', [2178525, 2178530], null], [179580, 'done', [2178600], '2026-12-03T09:00:00+01:00']],
            array_map(static fn (Picklist $picklist) => [$picklist->getId(), $picklist->getProcessState(), $picklist->getFilterOptions()->getOrderIds(), $picklist->getDoneDate()?->format(DATE_ATOM)], $result->getEntries()),
        );
    }

    public function testThePageSizeOfPicklistsCanBeChosen(): void
    {
        $this->respond('{"page":1,"totalsCount":179580,"isLastPage":false,"lastPageNumber":179580,"itemsPerPage":1,"entries":[]}');

        $result = $this->service->fulfilment($this->config())->getPicklistsPage(1, 1);

        $this->assertRequest('GET', '/rest/fulfillment/picklist', ['page' => '1', 'itemsPerPage' => '1']);
        self::assertInstanceOf(PicklistsResponse::class, $result);
        self::assertSame([], $result->getEntries());
    }

    public function testAPageOfPicklistsGivesTheErrorBack(): void
    {
        $error = ClientException::create(new Request('GET', 'fulfillment/picklist'), new Response(404, [], '{"error":"not found"}'));
        $this->respond($error);

        self::assertSame($error, $this->service->fulfilment($this->config())->getPicklistsPage());
    }
}
