<?php

namespace PM\PlentyMarketsBundle\Component\Provider;

use PM\PlentyMarketsBundle\Component\Model\Fulfilment\Picklist;
use PM\PlentyMarketsBundle\Component\Model\Order\Order;
use PM\PlentyMarketsBundle\Component\Response\PicklistsResponse;
use PM\PlentyMarketsBundle\Component\RestfulUrl;
use Symfony\Component\HttpFoundation\Request;
use Throwable;

class FulfilmentProvider extends BaseProvider
{
    public function getById(int $picklistId): Throwable|Picklist
    {
        $response = $this->getResponse(Request::METHOD_GET, sprintf(RestfulUrl::FULFILMENT_PICKLIST, $picklistId));

        if ($response instanceof Throwable) {
            return $response;
        }

        $body = $this->getBodyContentsWithFixedDate($response);

        try {
            return $this->getService()->getSerializer()->deserialize($body, Picklist::class, 'json');
        } catch (Throwable $throwable) {
            return $throwable;
        }
    }

    /**
     * One page of all picklists, oldest first. plenty filters them neither by order nor by date
     * and sorts only ascending, so the newest are on the last page (lastPageNumber). At most 100
     * per page.
     */
    public function getPicklistsPage(int $page = 1, int $itemsPerPage = 100): Throwable|PicklistsResponse
    {
        $response = $this->getResponse(Request::METHOD_GET, RestfulUrl::FULFILMENT_PICKLISTS, [
            'query' => ['page' => $page, 'itemsPerPage' => $itemsPerPage],
        ]);

        if ($response instanceof Throwable) {
            return $response;
        }

        $body = $this->getBodyContentsWithFixedDate($response);

        try {
            return $this->getService()->getSerializer()->deserialize($body, PicklistsResponse::class, 'json');
        } catch (Throwable $throwable) {
            return $throwable;
        }
    }
}
