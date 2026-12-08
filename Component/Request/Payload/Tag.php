<?php

namespace PM\PlentyMarketsBundle\Component\Request\Payload;

use PM\PlentyMarketsBundle\Component\Config\TagType;
use PM\PlentyMarketsBundle\Component\Request\Payload;
use PM\PlentyMarketsBundle\Component\RestfulUrl;
use Symfony\Component\HttpFoundation\Request;

class Tag
{
    public static function postRelationship(int $tagId, TagType $tagType, string $relationshipValue, string $relationshipUUID5 = ''): Payload
    {
        $payload = new Payload();
        $payload
            ->setResource(RestfulUrl::TAGS_RELATIONSHIPS)
            ->setMethod(Request::METHOD_POST)
            ->setBody(
                [
                    'tagId' => $tagId,
                    'tagType' => $tagType->name,
                    'relationshipValue' => $relationshipValue,
                    'relationshipUUID5' => $relationshipUUID5,
                ]
            );

        return $payload;
    }

    /**
     * Deletes one relationship by its id (TagRelationship::getId()), as
     * TagsProvider::deleteRelationship() does.
     */
    public static function deleteRelationship(int $relationshipId): Payload
    {
        return (new Payload())
            ->setResource(sprintf(RestfulUrl::TAGS_RELATIONSHIP_V2, $relationshipId))
            ->setMethod(Request::METHOD_DELETE);
    }
}
