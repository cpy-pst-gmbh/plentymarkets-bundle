<?php

namespace PM\PlentyMarketsBundle\Component\Provider;

use GuzzleHttp\RequestOptions;
use PM\PlentyMarketsBundle\Component\Model\Account\ContactBank;
use PM\PlentyMarketsBundle\Component\RestfulUrl;
use Symfony\Component\HttpFoundation\Request;
use Throwable;

use function array_filter;
use function sprintf;

/**
 * Bank accounts of contacts and orders in plentymarkets (accounts/contacts/banks).
 *
 * A bank account with orderId belongs to that order. plenty has no route that lists the bank
 * accounts of an order: keep the ID postBank() gives back and read it with getBank().
 */
class ContactBanksProvider extends BaseProvider
{
    /**
     * Creates a bank account. Fields left null are not sent, the ID never is.
     */
    public function postBank(ContactBank $bank): Throwable|ContactBank
    {
        return $this->send(Request::METHOD_POST, RestfulUrl::ACCOUNT_CONTACT_BANKS, self::fields($bank));
    }

    /**
     * One bank account by its ID.
     */
    public function getBank(int $contactBankId): Throwable|ContactBank
    {
        return $this->send(Request::METHOD_GET, sprintf(RestfulUrl::ACCOUNT_CONTACT_BANK, $contactBankId));
    }

    /**
     * The bank accounts of a contact.
     *
     * @return Throwable|list<ContactBank>
     */
    public function getByContactId(int $contactId): Throwable|array
    {
        $response = $this->getResponse(Request::METHOD_GET, sprintf(RestfulUrl::ACCOUNT_CONTACT_BANKS_OF_CONTACT, $contactId));

        if ($response instanceof Throwable) {
            return $response;
        }

        try {
            /** @var list<ContactBank> */
            return $this->getService()->getSerializer()->deserialize($response->getBody()->getContents(), ContactBank::class.'[]', 'json');
        } catch (Throwable $throwable) {
            return $throwable;
        }
    }

    /**
     * Changes a bank account. Fields left null are not sent, so they stay as they are.
     */
    public function putBank(int $contactBankId, ContactBank $bank): Throwable|ContactBank
    {
        return $this->send(Request::METHOD_PUT, sprintf(RestfulUrl::ACCOUNT_CONTACT_BANK, $contactBankId), self::fields($bank));
    }

    /**
     * @param array<string, int|string>|null $body
     */
    private function send(string $method, string $path, ?array $body = null): Throwable|ContactBank
    {
        $response = $this->getResponse($method, $path, null === $body ? [] : [RequestOptions::JSON => $body]);

        if ($response instanceof Throwable) {
            return $response;
        }

        try {
            return $this->getService()->getSerializer()->deserialize($response->getBody()->getContents(), ContactBank::class, 'json');
        } catch (Throwable $throwable) {
            return $throwable;
        }
    }

    /**
     * @return array<string, int|string>
     */
    private static function fields(ContactBank $bank): array
    {
        return array_filter([
            'contactId' => $bank->getContactId(),
            'orderId' => $bank->getOrderId(),
            'accountOwner' => $bank->getAccountOwner(),
            'bankName' => $bank->getBankName(),
            'iban' => $bank->getIban(),
            'bic' => $bank->getBic(),
            'lastUpdateBy' => $bank->getLastUpdateBy(),
        ], static fn (int|string|null $value): bool => null !== $value);
    }
}
