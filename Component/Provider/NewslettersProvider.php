<?php

namespace PM\PlentyMarketsBundle\Component\Provider;

use GuzzleHttp\RequestOptions;
use PM\PlentyMarketsBundle\Component\Model\Newsletter\Recipient;
use PM\PlentyMarketsBundle\Component\RestfulUrl;
use Symfony\Component\HttpFoundation\Request;
use Throwable;
use UnexpectedValueException;

use function array_values;
use function is_array;
use function json_decode;
use function json_encode;
use function sprintf;

use const JSON_THROW_ON_ERROR;

/**
 * Recipients of the newsletter folders in plentymarkets (newsletters/recipients).
 *
 * plenty has no date of the last change on a recipient: who wants to know what changed reads the
 * whole folder with getFolderRecipients(), one request however many there are. A recipient that
 * signs off is deleted, plenty keeps no state for it.
 */
class NewslettersProvider extends BaseProvider
{
    /**
     * All recipients of a folder, confirmed or not, in one request. plenty answers with an object
     * keyed by position; the keys are dropped.
     *
     * @return Throwable|list<Recipient>
     */
    public function getFolderRecipients(int $folderId): Throwable|array
    {
        $response = $this->getResponse(Request::METHOD_GET, sprintf(RestfulUrl::NEWSLETTER_FOLDER_RECIPIENTS, $folderId));

        if ($response instanceof Throwable) {
            return $response;
        }

        return $this->recipients($response->getBody()->getContents());
    }

    /**
     * The recipients with this email address, in one folder or, without $folderId, in all.
     * Unlike GET newsletters/recipients/{id}, which answers 500 for one that is gone, this gives
     * an empty list, so it also tells whether a deletion went through.
     *
     * @return Throwable|list<Recipient>
     */
    public function getRecipientsByEmail(string $email, ?int $folderId = null): Throwable|array
    {
        $query = ['email' => $email];
        if (null !== $folderId) {
            $query['folderId'] = $folderId;
        }

        $response = $this->getResponse(Request::METHOD_GET, RestfulUrl::NEWSLETTER_RECIPIENTS, [RequestOptions::QUERY => $query]);

        if ($response instanceof Throwable) {
            return $response;
        }

        return $this->recipients($response->getBody()->getContents());
    }

    /**
     * Deletes a recipient, from its folder and from plenty. plenty answers with the recipient as
     * it was; read back with getRecipientsByEmail() to be sure it is gone.
     */
    public function deleteRecipient(int $recipientId): Throwable|Recipient
    {
        $response = $this->getResponse(Request::METHOD_DELETE, sprintf(RestfulUrl::NEWSLETTER_RECIPIENT, $recipientId));

        if ($response instanceof Throwable) {
            return $response;
        }

        try {
            return $this->getService()->getSerializer()->deserialize($response->getBody()->getContents(), Recipient::class, 'json');
        } catch (Throwable $throwable) {
            return $throwable;
        }
    }

    /**
     * @return Throwable|list<Recipient>
     */
    private function recipients(string $body): Throwable|array
    {
        try {
            $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
            if (false === is_array($data)) {
                throw new UnexpectedValueException('plenty did not answer with a list of recipients');
            }

            /** @var list<Recipient> */
            return $this->getService()->getSerializer()->deserialize(json_encode(array_values($data), JSON_THROW_ON_ERROR), Recipient::class.'[]', 'json');
        } catch (Throwable $throwable) {
            return $throwable;
        }
    }
}
