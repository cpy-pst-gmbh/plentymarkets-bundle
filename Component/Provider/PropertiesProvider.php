<?php

namespace PM\PlentyMarketsBundle\Component\Provider;

use GuzzleHttp\RequestOptions;
use PM\PlentyMarketsBundle\Component\Model\Property\Relation;
use PM\PlentyMarketsBundle\Component\Model\Property\Selection;
use PM\PlentyMarketsBundle\Component\Response\PropertiesResponse;
use PM\PlentyMarketsBundle\Component\Response\PropertyRelationsResponse;
use PM\PlentyMarketsBundle\Component\Response\PropertySelectionsResponse;
use PM\PlentyMarketsBundle\Component\RestfulUrl;
use Symfony\Component\HttpFoundation\Request;
use Throwable;

class PropertiesProvider extends BaseProvider
{
    public function getAll(int $page = 1, array $query = []): array|Throwable
    {
        $response = $this->getResponse(
            Request::METHOD_GET,
            RestfulUrl::PROPERTIES,
            [
                RequestOptions::QUERY => array_merge(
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

        /** @var PropertiesResponse $data */
        $data = $this->getService()->getSerializer()->deserialize($response->getBody()->getContents(), PropertiesResponse::class, 'json');

        if (true === $data->isIsLastPage()) {
            return $data->getEntries();
        }

        /* Get other pages */
        $merged = $this->getAll($page + 1, $query);
        if ($merged instanceof Throwable) {
            $this->getService()->getLogger()->error(
                'PropertyProvider:getAll got some exception importing more pages',
                [
                    'message' => $merged->getMessage(),
                ]
            );

            $merged = [];
        }

        return array_merge($data->getEntries(), $merged);
    }

    /**
     * All values of a selection property, from all pages.
     *
     * @return list<Selection>|Throwable
     */
    public function getSelections(int $propertyId, int $itemsPerPage = 250): array|Throwable
    {
        $selections = [];
        $page = 1;

        do {
            $response = $this->getResponse(
                Request::METHOD_GET,
                RestfulUrl::PROPERTIES_SELECTIONS,
                [
                    RequestOptions::QUERY => [
                        'propertyId' => $propertyId,
                        'itemsPerPage' => $itemsPerPage,
                        'page' => $page,
                    ],
                ]
            );

            if ($response instanceof Throwable) {
                return $response;
            }

            /** @var PropertySelectionsResponse $data */
            $data = $this->getService()->getSerializer()->deserialize($response->getBody()->getContents(), PropertySelectionsResponse::class, 'json');
            $selections = array_merge($selections, $data->getEntries());
            ++$page;
        } while (false === $data->isIsLastPage());

        return $selections;
    }

    public function putRelationValue(int $apiId, string $value): bool|Throwable
    {
        $response = $this->getResponse(
            Request::METHOD_PUT,
            sprintf(RestfulUrl::PROPERTIES_RELATIONS_VALUES_BY_ID, $apiId),
            [
                RequestOptions::JSON => [
                    'lang' => 'de',
                    'value' => $value,
                ],
            ]
        );

        if ($response instanceof Throwable) {
            return $response;
        }

        return true;
    }

    /**
     * The relation of a property to a target, null without one. The answer is a plain list
     * without pages. plentymarkets ignores filters it does not know and then answers with every
     * relation, so the match is checked here once more.
     */
    public function getRelation(int $propertyId, string $relationTypeIdentifier, int $relationTargetId): Relation|Throwable|null
    {
        $response = $this->getResponse(
            Request::METHOD_GET,
            RestfulUrl::PROPERTIES_RELATIONS,
            [
                RequestOptions::QUERY => [
                    'propertyId' => $propertyId,
                    'relationTargetId' => $relationTargetId,
                    'relationTypeIdentifier' => $relationTypeIdentifier,
                ],
            ]
        );

        if ($response instanceof Throwable) {
            return $response;
        }

        /** @var list<Relation> $relations */
        $relations = $this->getService()->getSerializer()->deserialize($response->getBody()->getContents(), Relation::class.'[]', 'json');

        foreach ($relations as $relation) {
            if ($propertyId === $relation->getPropertyId() && $relationTypeIdentifier === $relation->getRelationTypeIdentifier() && $relationTargetId === $relation->getRelationTargetId()) {
                return $relation;
            }
        }

        return null;
    }

    /**
     * All relations of one property and type, with their values, from all pages (at most 50 a
     * page). Like getRelation(), the match is checked here once more.
     *
     * @return list<Relation>|Throwable
     */
    public function getRelations(int $propertyId, string $relationTypeIdentifier): array|Throwable
    {
        $relations = [];
        $page = 1;

        do {
            $response = $this->getResponse(
                Request::METHOD_GET,
                RestfulUrl::PROPERTIES_RELATIONS,
                [
                    RequestOptions::QUERY => [
                        'propertyId' => $propertyId,
                        'relationTypeIdentifier' => $relationTypeIdentifier,
                        'paginate' => 1,
                        'itemsPerPage' => 50,
                        'page' => $page,
                    ],
                ]
            );

            if ($response instanceof Throwable) {
                return $response;
            }

            /** @var PropertyRelationsResponse $data */
            $data = $this->getService()->getSerializer()->deserialize($response->getBody()->getContents(), PropertyRelationsResponse::class, 'json');
            foreach ($data->getEntries() as $relation) {
                if ($propertyId === $relation->getPropertyId() && $relationTypeIdentifier === $relation->getRelationTypeIdentifier()) {
                    $relations[] = $relation;
                }
            }

            ++$page;
        } while (false === $data->isIsLastPage());

        return $relations;
    }

    public function postRelation(int $propertyId, string $relationTypeIdentifier, int $relationTargetId, ?int $selectionRelationId): int|Throwable
    {
        $options = [
            RequestOptions::JSON => [
                'propertyId' => $propertyId,
                'relationTypeIdentifier' => $relationTypeIdentifier,
                'relationTargetId' => $relationTargetId,
                'selectionRelationId' => $selectionRelationId,
            ],
        ];

        $response = $this->getResponse(Request::METHOD_POST, RestfulUrl::PROPERTIES_RELATIONS, $options);
        if ($response instanceof Throwable) {
            return $response;
        }

        $responseJson = json_decode($response->getBody()->getContents(), true);

        return $responseJson['id'];
    }

    public function postRelationValue(int $relationId, string $value): int|Throwable
    {
        $options = [
            RequestOptions::JSON => [
                'propertyRelationId' => $relationId,
                'lang' => 'de',
                'value' => $value,
            ],
        ];

        $response = $this->getResponse(Request::METHOD_POST, RestfulUrl::PROPERTIES_RELATIONS_VALUES, $options);
        if ($response instanceof Throwable) {
            return $response;
        }

        $responseJson = json_decode($response->getBody()->getContents(), true);

        return $responseJson['id'];
    }

    /**
     * Deletes a relation of a property to a record, its values go with it.
     */
    public function deleteRelation(int $relationId): ?Throwable
    {
        $response = $this->getResponse(Request::METHOD_DELETE, sprintf(RestfulUrl::PROPERTIES_RELATION, $relationId));

        return $response instanceof Throwable ? $response : null;
    }
}
