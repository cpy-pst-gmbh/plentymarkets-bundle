<?php

namespace PM\PlentyMarketsBundle\Component\Response;

use PM\PlentyMarketsBundle\Component\Model\Fulfilment\Picklist;

class PicklistsResponse extends PaginationResponse
{
    /** @var list<\PM\PlentyMarketsBundle\Component\Model\Fulfilment\Picklist> */
    private array $entries = [];

    /**
     * @return Picklist[]
     */
    public function getEntries(): array
    {
        return $this->entries;
    }

    /**
     * @param Picklist[] $entries
     */
    public function setEntries(array $entries): self
    {
        $this->entries = $entries;

        return $this;
    }
}
