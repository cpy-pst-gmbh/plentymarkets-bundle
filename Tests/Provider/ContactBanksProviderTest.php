<?php

namespace PM\PlentyMarketsBundle\Tests\Provider;

use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PM\PlentyMarketsBundle\Component\Model\Account\ContactBank;
use PM\PlentyMarketsBundle\Component\Provider\ContactBanksProvider;
use Throwable;

use function array_map;

/** The bank accounts of contacts and orders: create, read one, read those of a contact, change. */
final class ContactBanksProviderTest extends ProviderTestCase
{
    public function testABankAccountIsCreatedForAnOrderWithTheFieldsGiven(): void
    {
        $this->respond(['id' => 4711, 'orderId' => 2158402, 'accountOwner' => 'Erika Muster', 'iban' => 'DE00999999990000000001', 'bic' => 'TESTDEFFXXX', 'lastUpdateBy' => 'backend']);

        $bank = $this->provider()->postBank((new ContactBank())
            ->setId(99)
            ->setOrderId(2158402)
            ->setAccountOwner('Erika Muster')
            ->setIban('DE00999999990000000001')
            ->setBic('TESTDEFFXXX')
            ->setLastUpdateBy(ContactBank::LAST_UPDATE_BY_BACKEND));

        $this->assertRequest('POST', '/rest/accounts/contacts/banks', []);
        self::assertSame([
            'orderId' => 2158402,
            'accountOwner' => 'Erika Muster',
            'iban' => 'DE00999999990000000001',
            'bic' => 'TESTDEFFXXX',
            'lastUpdateBy' => 'backend',
        ], $this->body(), 'Without the ID and without the fields left null.');
        self::assertInstanceOf(ContactBank::class, $bank);
        self::assertSame([4711, 2158402, null, 'DE00999999990000000001'], [$bank->getId(), $bank->getOrderId(), $bank->getContactId(), $bank->getIban()]);
    }

    public function testACreatedBankAccountGivesTheErrorBack(): void
    {
        $error = self::error(422);
        $this->respond($error);

        self::assertSame($error, $this->provider()->postBank((new ContactBank())->setOrderId(1)));
    }

    public function testAnUnreadableAnswerOfACreatedBankAccountIsAnError(): void
    {
        $this->respond('{"id":');

        self::assertInstanceOf(Throwable::class, $this->provider()->postBank((new ContactBank())->setOrderId(1)));
    }

    public function testABankAccountIsReadByItsId(): void
    {
        $this->respond(self::fixture('Model/Account/ContactBank'));

        $bank = $this->provider()->getBank(1001);

        $this->assertRequest('GET', '/rest/accounts/contacts/banks/1001', []);
        self::assertInstanceOf(ContactBank::class, $bank);
        self::assertSame([1001, 1003, 'value-6'], [$bank->getId(), $bank->getOrderId(), $bank->getIban()]);
    }

    public function testABankAccountThatIsGoneGivesTheErrorBack(): void
    {
        $error = self::error(404);
        $this->respond($error);

        self::assertSame($error, $this->provider()->getBank(1001));
    }

    public function testTheBankAccountsOfAContactAreRead(): void
    {
        $this->respond([self::fixture('Model/Account/ContactBank'), ['id' => 4711, 'contactId' => 1002, 'iban' => 'DE00999999990000000001']]);

        $banks = $this->provider()->getByContactId(1002);

        $this->assertRequest('GET', '/rest/accounts/contacts/1002/banks', []);
        self::assertIsArray($banks);
        self::assertContainsOnlyInstancesOf(ContactBank::class, $banks);
        self::assertSame([1001, 4711], array_map(static fn (ContactBank $bank): ?int => $bank->getId(), $banks));
    }

    public function testAContactWithoutBankAccountsHasAnEmptyList(): void
    {
        $this->respond([]);

        self::assertSame([], $this->provider()->getByContactId(1002));
    }

    public function testTheBankAccountsOfAContactGiveTheErrorBack(): void
    {
        $error = self::error(404);
        $this->respond($error);

        self::assertSame($error, $this->provider()->getByContactId(1002));
    }

    public function testABankAccountIsChangedWithTheFieldsGiven(): void
    {
        $this->respond(['id' => 4711, 'orderId' => 2158402, 'bic' => 'TESTDEFFXXX', 'bankName' => 'Testbank']);

        $bank = $this->provider()->putBank(4711, (new ContactBank())->setBic('TESTDEFFXXX')->setBankName('Testbank'));

        $this->assertRequest('PUT', '/rest/accounts/contacts/banks/4711', []);
        self::assertSame(['bankName' => 'Testbank', 'bic' => 'TESTDEFFXXX'], $this->body());
        self::assertInstanceOf(ContactBank::class, $bank);
        self::assertSame('Testbank', $bank->getBankName());
    }

    public function testAChangedBankAccountGivesTheErrorBack(): void
    {
        $error = self::error(404);
        $this->respond($error);

        self::assertSame($error, $this->provider()->putBank(4711, (new ContactBank())->setBic('TESTDEFFXXX')));
    }

    private function provider(): ContactBanksProvider
    {
        return $this->service->contactBanks($this->config());
    }

    private static function error(int $status): RequestException
    {
        $error = ClientException::create(new Request('GET', 'https://p12345.my.plentysystems.com/rest/accounts/contacts/banks'), new Response($status, [], '{"error":{"message":"Not found"}}'));
        self::assertInstanceOf(ClientException::class, $error);

        return $error;
    }
}
