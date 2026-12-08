<?php

namespace PM\PlentyMarketsBundle\Component\Request\Payload;

use PM\PlentyMarketsBundle\Component\Request\Payload;
use PM\PlentyMarketsBundle\Component\RestfulUrl;
use Symfony\Component\HttpFoundation\Request;

/**
 * Relations of properties and their values for a batch, as PropertiesProvider sends them one by
 * one. A new value needs the id of its relation: create the relations in one batch and their
 * values in the next.
 */
class Property
{
    public static function postRelation(int $propertyId, string $relationTypeIdentifier, int $relationTargetId, ?int $selectionRelationId = null): Payload
    {
        return (new Payload())
            ->setResource(self::resource(RestfulUrl::PROPERTIES_RELATIONS))
            ->setMethod(Request::METHOD_POST)
            ->setBody([
                'propertyId' => $propertyId,
                'relationTypeIdentifier' => $relationTypeIdentifier,
                'relationTargetId' => $relationTargetId,
                'selectionRelationId' => $selectionRelationId,
            ]);
    }

    public static function postRelationValue(int $relationId, string $value, string $lang = 'de'): Payload
    {
        return (new Payload())
            ->setResource(self::resource(RestfulUrl::PROPERTIES_RELATIONS_VALUES))
            ->setMethod(Request::METHOD_POST)
            ->setBody([
                'propertyRelationId' => $relationId,
                'lang' => $lang,
                'value' => $value,
            ]);
    }

    /**
     * Changes a value by its own id (RelationValue::getId()).
     */
    public static function putRelationValue(int $valueId, string $value, string $lang = 'de'): Payload
    {
        return (new Payload())
            ->setResource(self::resource(sprintf(RestfulUrl::PROPERTIES_RELATIONS_VALUES_BY_ID, $valueId)))
            ->setMethod(Request::METHOD_PUT)
            ->setBody([
                'lang' => $lang,
                'value' => $value,
            ]);
    }

    /**
     * Deletes a relation, its values go with it.
     */
    public static function deleteRelation(int $relationId): Payload
    {
        return (new Payload())
            ->setResource(self::resource(sprintf(RestfulUrl::PROPERTIES_RELATION, $relationId)))
            ->setMethod(Request::METHOD_DELETE);
    }

    /**
     * The property paths start with /rest/ themselves, a batch wants them without the slash.
     */
    private static function resource(string $path): string
    {
        return ltrim($path, '/');
    }
}
