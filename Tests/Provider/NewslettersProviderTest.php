<?php

namespace PM\PlentyMarketsBundle\Tests\Provider;

use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PM\PlentyMarketsBundle\Component\Model\Newsletter\Recipient;
use PM\PlentyMarketsBundle\Component\Provider\NewslettersProvider;
use Throwable;

use function array_map;

/** Newsletter recipients: a whole folder, by email address, deleting one. */
final class NewslettersProviderTest extends ProviderTestCase
{
    public function testAFolderIsReadWholeAndThePositionKeysAreDropped(): void
    {
        $this->respond(['10934' => self::fixture('Model/Newsletter/Recipient'), '7' => ['id' => 140937, 'folderId' => 18, 'contactId' => 0, 'email' => 'erika@example.com', 'confirmedTimestamp' => '0000-00-00 00:00:00']]);

        $recipients = $this->provider()->getFolderRecipients(18);

        $this->assertRequest('GET', '/rest/newsletters/folders/18/recipients', []);
        self::assertIsArray($recipients);
        self::assertSame([0, 1], array_keys($recipients));
        self::assertSame([1001, 140937], array_map(static fn (Recipient $recipient): ?int => $recipient->getId(), $recipients));
        self::assertSame(['erika@example.com', '0000-00-00 00:00:00'], [$recipients[1]->getEmail(), $recipients[1]->getConfirmedTimestamp()]);
    }

    public function testAnEmptyFolderIsAnEmptyList(): void
    {
        $this->respond([]);

        self::assertSame([], $this->provider()->getFolderRecipients(18));
    }

    public function testAFolderGivesTheErrorBack(): void
    {
        $error = self::error(404);
        $this->respond($error);

        self::assertSame($error, $this->provider()->getFolderRecipients(18));
    }

    public function testAnUnreadableFolderIsAnError(): void
    {
        $this->respond('{"1":');

        self::assertInstanceOf(Throwable::class, $this->provider()->getFolderRecipients(18));
    }

    public function testAFolderThatIsNoListIsAnError(): void
    {
        $this->respond('"nothing"');

        self::assertInstanceOf(Throwable::class, $this->provider()->getFolderRecipients(18));
    }

    public function testRecipientsAreFoundByEmailInOneFolder(): void
    {
        $this->respond([self::fixture('Model/Newsletter/Recipient')]);

        $recipients = $this->provider()->getRecipientsByEmail('erika@example.com', 18);

        $this->assertRequest('GET', '/rest/newsletters/recipients', ['email' => 'erika@example.com', 'folderId' => '18']);
        self::assertIsArray($recipients);
        self::assertCount(1, $recipients);
        self::assertSame(1001, $recipients[0]->getId());
    }

    public function testRecipientsAreFoundByEmailInAllFolders(): void
    {
        $this->respond([]);

        self::assertSame([], $this->provider()->getRecipientsByEmail('erika@example.com'));
        $this->assertRequest('GET', '/rest/newsletters/recipients', ['email' => 'erika@example.com']);
    }

    public function testARecipientIsDeletedAndComesBackAsItWas(): void
    {
        $this->respond(self::fixture('Model/Newsletter/Recipient'));

        $recipient = $this->provider()->deleteRecipient(1001);

        $this->assertRequest('DELETE', '/rest/newsletters/recipients/1001', []);
        self::assertInstanceOf(Recipient::class, $recipient);
        self::assertSame(1001, $recipient->getId());
    }

    public function testADeletionThatFailsGivesTheErrorBack(): void
    {
        $error = self::error(404);
        $this->respond($error);

        self::assertSame($error, $this->provider()->deleteRecipient(1001));
    }

    private function provider(): NewslettersProvider
    {
        return $this->service->newsletters($this->config());
    }

    private static function error(int $status): RequestException
    {
        $error = ClientException::create(new Request('GET', 'https://p12345.my.plentysystems.com/rest/newsletters/folders/18/recipients'), new Response($status, [], '{"error":{"message":"Not found"}}'));
        self::assertInstanceOf(ClientException::class, $error);

        return $error;
    }
}
