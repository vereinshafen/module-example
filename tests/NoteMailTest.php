<?php

namespace Vereinshafen\Example\Tests;

use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Vereinshafen\Core\Tests\Support\ModuleTestCase;

// The module's tests are not autoloaded; the shared trait is loaded here.
require_once __DIR__ . '/ExampleFixture.php';

#[SkipDatabaseRollback]
final class NoteMailTest extends ModuleTestCase
{
    use ExampleFixture;

    #[Test]
    public function MAIL_01_NotesSentToTheAddress(): void
    {
        $client = self::startExample();
        self::storeNote('Boot kranen', new DateTimeImmutable('2026-01-20 09:00 UTC'));
        self::storeNote('Steg streichen', new DateTimeImmutable('2026-03-05 18:30 UTC'));

        self::sendField($client, '/example/mail', 'recipient', 'kasse@example.org');

        self::assertResponseStatusCodeSame(303);
        $outbox = self::outbox();
        self::assertCount(1, $outbox);
        self::assertSame('kasse@example.org', $outbox[0]['recipient']);
        self::assertSame('Notizen: 2', $outbox[0]['subject']);
        $lines = explode("\n", str_replace("\r\n", "\n", $outbox[0]['body']));
        $newest = self::lineWith($lines, 'Steg streichen');
        $older = self::lineWith($lines, 'Boot kranen');
        self::assertLessThan($older, $newest, 'The newest note is not listed first.');
    }

    /** @return iterable<string, array{string, string}> address, expected message */
    public static function badAddresses(): iterable
    {
        yield 'blank' => ['', 'Bitte eine Adresse eingeben.'];
        yield 'invalid' => ['keine-adresse', 'Das ist keine gültige E-Mail-Adresse.'];
    }

    #[Test]
    #[DataProvider('badAddresses')]
    public function MAIL_02_BadAddressRefused(string $address, string $message): void
    {
        $client = self::startExample();
        self::storeNote('Steg streichen', new DateTimeImmutable('2026-03-05 18:30 UTC'));

        $page = self::sendField($client, '/example/mail', 'recipient', $address);

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString($message, $page->text());
        self::assertSame([], self::outbox());
    }
}
