<?php

namespace PM\PlentyMarketsBundle\Tests\Provider;

use PM\PlentyMarketsBundle\Component\Model\Property\Selection;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PM\PlentyMarketsBundle\Component\Model\Property\Property;
use PM\PlentyMarketsBundle\Component\Model\Property\PropertyName;
use PM\PlentyMarketsBundle\Component\Model\Property\Relation;
use PM\PlentyMarketsBundle\Component\Model\Property\RelationValue;
use PM\PlentyMarketsBundle\Component\Request\Batch;
use PM\PlentyMarketsBundle\Component\Request\Payload\Property as PropertyPayload;

/** The properties and their relations; the paths of this provider start with /rest/ themselves. */
final class PropertiesProviderTest extends ProviderTestCase
{
    public function testAllPropertiesOfASinglePageAreReturnedAsModels(): void
    {
        $this->respond(self::fixture('Response/PropertiesResponse'));

        $properties = $this->service->properties($this->config())->getAll();

        $this->assertRequestCount(1);
        $this->assertRequest('GET', '/rest/properties', ['page' => '1']);
        self::assertContainsOnlyInstancesOf(Property::class, $properties);
        self::assertSame([3913, 3922], array_map(static fn (Property $property): ?int => $property->getId(), $properties));
    }

    public function testEveryFieldOfAPropertyIsRead(): void
    {
        $this->respond(['isLastPage' => true, 'entries' => [self::fixture('Model/Property/Property')]]);

        $property = $this->service->properties($this->config())->getAll()[0];

        self::assertSame(2925, $property->getId());
        self::assertSame(2926, $property->getPropertyId());
        self::assertSame('value-1927', $property->getCast());
        self::assertSame('value-1928', $property->getTypeIdentifier());
        self::assertSame(2929, $property->getPropertyGroupId());
        self::assertContainsOnlyInstancesOf(PropertyName::class, $property->getNames());
        self::assertSame(2932, $property->getNames()[0]->getId());
    }

    public function testTheFollowingPagesAreFetchedAndMergedInOrder(): void
    {
        $this->respond(self::page(false, [1, 2]), self::page(true, [3]));

        $properties = $this->service->properties($this->config())->getAll(1, ['with' => 'names']);

        $this->assertRequestCount(2);
        $this->assertRequest('GET', '/rest/properties', ['page' => '1', 'with' => 'names'], 0);
        $this->assertRequest('GET', '/rest/properties', ['page' => '2', 'with' => 'names'], 1);
        self::assertSame([1, 2, 3], array_map(static fn (Property $property): ?int => $property->getId(), $properties));
    }

    public function testThePageArgumentWinsOverAPageInTheQuery(): void
    {
        $this->respond(self::page(false, [1]), self::page(true, [2]));

        $this->service->properties($this->config())->getAll(1, ['page' => 6]);

        // Before #60 the query's page won, and every round asked for page 6 again.
        $this->assertRequestCount(2);
        $this->assertRequest('GET', '/rest/properties', ['page' => '1'], 0);
        $this->assertRequest('GET', '/rest/properties', ['page' => '2'], 1);
    }

    public function testAnErrorOnTheFirstPageIsReturned(): void
    {
        $error = ClientException::create(new Request('GET', '/rest/properties'), new Response(404, [], '{}'));
        $this->respond($error);

        self::assertSame($error, $this->service->properties($this->config())->getAll());
    }

    public function testAnErrorOnALaterPageIsGivenBack(): void
    {
        $error = ClientException::create(new Request('GET', '/rest/properties'), new Response(404, [], '{}'));
        $this->respond(self::page(false, [1, 2]), $error);

        $properties = $this->service->properties($this->config())->getAll();

        $this->assertRequestCount(2);
        // Before kianolyze #899 the pages before came back, as if there were no more.
        self::assertSame($error, $properties);
    }

    public function testARelationValueIsChangedInGerman(): void
    {
        $this->respond(self::fixture('Model/Property/RelationValue'));

        $result = $this->service->properties($this->config())->putRelationValue(77, 'Rot');

        self::assertTrue($result);
        $this->assertRequestCount(1);
        $this->assertRequest('PUT', '/rest/properties/relations/values/77', []);
        self::assertSame(['lang' => 'de', 'value' => 'Rot'], $this->body());
    }

    public function testChangingARelationValueReturnsTheError(): void
    {
        $error = ClientException::create(new Request('PUT', '/rest/properties/relations/values/77'), new Response(404, [], '{}'));
        $this->respond($error);

        self::assertSame($error, $this->service->properties($this->config())->putRelationValue(77, 'Rot'));
    }

    public function testARelationIsReadWithItsValues(): void
    {
        $this->respond([
            ['id' => 991, 'propertyId' => 5, 'relationTypeIdentifier' => 'item', 'relationTargetId' => 1234, 'selectionRelationId' => null, 'groupId' => 2, 'markup' => 0, 'createdAt' => '2026-11-17T14:15:11+01:00', 'updatedAt' => '2026-11-17T14:15:11+01:00', 'relationValues' => [['id' => 4711, 'propertyRelationId' => 991, 'lang' => 'de', 'value' => 'Blau']]],
        ]);

        $relation = $this->service->properties($this->config())->getRelation(5, 'item', 1234);

        $this->assertRequestCount(1);
        $this->assertRequest('GET', '/rest/properties/relations', ['propertyId' => '5', 'relationTargetId' => '1234', 'relationTypeIdentifier' => 'item']);
        self::assertInstanceOf(Relation::class, $relation);
        self::assertSame(991, $relation->getId());
        self::assertContainsOnlyInstancesOf(RelationValue::class, $relation->getRelationValues());
        self::assertSame(4711, $relation->getRelationValues()[0]->getId());
        self::assertSame('Blau', $relation->getRelationValues()[0]->getValue());
    }

    public function testOnlyTheExactRelationCounts(): void
    {
        // plentymarkets ignores filters it does not know and answers with every relation.
        $this->respond([
            ['id' => 1, 'propertyId' => 5, 'relationTypeIdentifier' => 'item', 'relationTargetId' => 999, 'relationValues' => []],
            ['id' => 2, 'propertyId' => 6, 'relationTypeIdentifier' => 'item', 'relationTargetId' => 1234, 'relationValues' => []],
            ['id' => 3, 'propertyId' => 5, 'relationTypeIdentifier' => 'category', 'relationTargetId' => 1234, 'relationValues' => []],
            ['id' => 4, 'propertyId' => 5, 'relationTypeIdentifier' => 'item', 'relationTargetId' => 1234, 'relationValues' => []],
        ]);

        self::assertSame(4, $this->service->properties($this->config())->getRelation(5, 'item', 1234)?->getId());
    }

    public function testWithoutARelationNullIsReturned(): void
    {
        $this->respond([]);

        self::assertNull($this->service->properties($this->config())->getRelation(5, 'item', 1234));
    }

    public function testReadingARelationReturnsTheError(): void
    {
        $error = ClientException::create(new Request('GET', '/rest/properties/relations'), new Response(404, [], '{}'));
        $this->respond($error);

        self::assertSame($error, $this->service->properties($this->config())->getRelation(5, 'item', 1234));
    }

    public function testARelationIsCreatedAndItsIdReturned(): void
    {
        $this->respond(['id' => 991, 'propertyId' => 5]);

        $id = $this->service->properties($this->config())->postRelation(5, 'item', 1234, 88);

        self::assertSame(991, $id);
        $this->assertRequestCount(1);
        $this->assertRequest('POST', '/rest/properties/relations', []);
        self::assertSame(
            ['propertyId' => 5, 'relationTypeIdentifier' => 'item', 'relationTargetId' => 1234, 'selectionRelationId' => 88],
            $this->body(),
        );
    }

    public function testARelationWithoutSelectionSendsNull(): void
    {
        $this->respond(['id' => 991]);

        $this->service->properties($this->config())->postRelation(5, 'item', 1234, null);

        self::assertSame(
            ['propertyId' => 5, 'relationTypeIdentifier' => 'item', 'relationTargetId' => 1234, 'selectionRelationId' => null],
            $this->body(),
        );
    }

    public function testCreatingARelationReturnsTheError(): void
    {
        $error = ClientException::create(new Request('POST', '/rest/properties/relations'), new Response(422, [], '{}'));
        $this->respond($error);

        self::assertSame($error, $this->service->properties($this->config())->postRelation(5, 'item', 1234, null));
    }

    public function testARelationValueIsCreatedInGermanAndItsIdReturned(): void
    {
        $this->respond(['id' => 4711, 'propertyRelationId' => 991]);

        $id = $this->service->properties($this->config())->postRelationValue(991, 'Blau');

        self::assertSame(4711, $id);
        $this->assertRequestCount(1);
        $this->assertRequest('POST', '/rest/properties/relations/values', []);
        self::assertSame(['propertyRelationId' => 991, 'lang' => 'de', 'value' => 'Blau'], $this->body());
    }

    public function testCreatingARelationValueReturnsTheError(): void
    {
        $error = ClientException::create(new Request('POST', '/rest/properties/relations/values'), new Response(422, [], '{}'));
        $this->respond($error);

        self::assertSame($error, $this->service->properties($this->config())->postRelationValue(991, 'Blau'));
    }

    /** @param list<int> $ids */
    public function testTheSelectionsOfAPropertyAreReadFromAllPages(): void
    {
        $selection = static fn (int $id, string $de): array => ['id' => $id, 'propertyId' => 363, 'relation' => ['relationValues' => [['lang' => 'en', 'value' => 'x'], ['lang' => 'de', 'value' => $de]]]];
        $this->respond(
            ['page' => 1, 'isLastPage' => false, 'entries' => [$selection(142, 'Solanum')]],
            ['page' => 2, 'isLastPage' => true, 'entries' => [$selection(164, 'Capsicum'), ['id' => 165, 'propertyId' => 363]]],
        );

        $selections = $this->service->properties($this->config())->getSelections(363);

        $this->assertRequestCount(2);
        $this->assertRequest('GET', '/rest/properties/selections', ['propertyId' => '363', 'itemsPerPage' => '250', 'page' => '1'], 0);
        $this->assertRequest('GET', '/rest/properties/selections', ['propertyId' => '363', 'itemsPerPage' => '250', 'page' => '2'], 1);
        self::assertContainsOnlyInstancesOf(Selection::class, $selections);
        self::assertSame([[142, 'Solanum'], [164, 'Capsicum'], [165, null]], array_map(static fn (Selection $selection): array => [$selection->getId(), $selection->getName('de')], $selections));
    }

    public function testSelectionsGiveTheErrorBack(): void
    {
        $error = ClientException::create(new Request('GET', '/rest/properties'), new Response(400, [], '{}'));
        $this->respond($error);

        self::assertSame($error, $this->service->properties($this->config())->getSelections(363));
    }

    public function testARelationIsDeleted(): void
    {
        $this->respond('');

        self::assertNull($this->service->properties($this->config())->deleteRelation(77));
        $this->assertRequestCount(1);
        $this->assertRequest('DELETE', '/rest/properties/relations/77', []);
    }

    public function testDeletingARelationGivesTheErrorBack(): void
    {
        $error = ClientException::create(new Request('GET', '/rest/properties'), new Response(400, [], '{}'));
        $this->respond($error);

        self::assertSame($error, $this->service->properties($this->config())->deleteRelation(77));
    }

    public function testAllRelationsOfAPropertyAreReadFromAllPages(): void
    {
        $relation = static fn (int $id, int $propertyId, string $type = 'item'): array => ['id' => $id, 'propertyId' => $propertyId, 'relationTypeIdentifier' => $type, 'relationTargetId' => $id * 10, 'relationValues' => [['id' => $id + 1, 'lang' => 'de', 'value' => '2027-03-01 00:00:00']]];
        $this->respond(
            ['page' => 1, 'isLastPage' => false, 'entries' => [$relation(1, 523), $relation(2, 523)]],
            ['page' => 2, 'isLastPage' => true, 'entries' => [$relation(3, 523), $relation(4, 99), $relation(5, 523, 'category')]],
        );

        $relations = $this->service->properties($this->config())->getRelations(523, 'item');

        $this->assertRequestCount(2);
        $this->assertRequest('GET', '/rest/properties/relations', ['propertyId' => '523', 'relationTypeIdentifier' => 'item', 'paginate' => '1', 'itemsPerPage' => '50', 'page' => '1'], 0);
        $this->assertRequest('GET', '/rest/properties/relations', ['propertyId' => '523', 'relationTypeIdentifier' => 'item', 'paginate' => '1', 'itemsPerPage' => '50', 'page' => '2'], 1);
        self::assertSame([1, 2, 3], array_map(static fn (Relation $relation): ?int => $relation->getId(), $relations), 'Other properties and types are left out.');
        self::assertSame('2027-03-01 00:00:00', $relations[0]->getRelationValues()[0]->getValue());
        self::assertSame(10, $relations[0]->getRelationTargetId());
    }

    public function testAFailedPageOfRelationsIsReturned(): void
    {
        $this->respond(['page' => 1, 'isLastPage' => false, 'entries' => []], ClientException::create(new Request('GET', '/rest/properties/relations'), new Response(404, [], '{}')));

        self::assertInstanceOf(ClientException::class, $this->service->properties($this->config())->getRelations(523, 'item'));
    }

    public function testRelationsAndValuesGoIntoABatchAsTheyAreSentOneByOne(): void
    {
        $this->respond([]);
        $batch = (new Batch(20))
            ->addPayload(PropertyPayload::postRelation(523, 'item', 17))
            ->addPayload(PropertyPayload::postRelationValue(77, '2027-03-01 00:00:00'))
            ->addPayload(PropertyPayload::putRelationValue(21, '2025-09-12 00:00:00'))
            ->addPayload(PropertyPayload::deleteRelation(77));

        $this->service->base($this->config())->getBatchResult($batch);

        self::assertSame([
            ['resource' => 'rest/properties/relations', 'method' => 'POST', 'body' => ['propertyId' => 523, 'relationTypeIdentifier' => 'item', 'relationTargetId' => 17, 'selectionRelationId' => null]],
            ['resource' => 'rest/properties/relations/values', 'method' => 'POST', 'body' => ['propertyRelationId' => 77, 'lang' => 'de', 'value' => '2027-03-01 00:00:00']],
            ['resource' => 'rest/properties/relations/values/21', 'method' => 'PUT', 'body' => ['lang' => 'de', 'value' => '2025-09-12 00:00:00']],
            ['resource' => 'rest/properties/relations/77', 'method' => 'DELETE', 'body' => []],
        ], $this->body()['payloads']);
    }

    private static function page(bool $isLastPage, array $ids): array
    {
        $page = self::fixture('Response/PropertiesResponse');
        $page['isLastPage'] = $isLastPage;
        $page['entries'] = array_map(static fn (int $id): array => ['id' => $id] + $page['entries'][0], $ids);

        return $page;
    }
}
