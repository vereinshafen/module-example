<?php

namespace Vereinshafen\Example\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\DomCrawler\Crawler;
use Vereinshafen\Core\Tests\Support\FinanceTestCase;
use Vereinshafen\Core\Tests\Support\GermanTexts;
use Vereinshafen\Example\Finance\LinesFormat;
use Vereinshafen\Finance\Account\AccountKinds;
use Vereinshafen\Finance\Import\ImportRefusal;
use Vereinshafen\Finance\Import\ImportService;
use Vereinshafen\Finance\Import\UnreadableEntry;
use Vereinshafen\Finance\Import\UnreadableFileException;
use Vereinshafen\Finance\Intake\IncomingBooking;

final class StatementFormatTest extends FinanceTestCase
{
    use GermanTexts;

    private const string HEAD = 'VEREINSHAFEN-EXAMPLE-LINES';

    protected static function modules(): array
    {
        return ['finance', 'example'];
    }

    #[Test]
    public function IMP_01_ParseBookings(): void
    {
        $statement = (new LinesFormat())->parse(self::importFile(self::twoBookings()));

        self::assertNull($statement->accountIdentifier);
        self::assertNull($statement->closing);
        self::assertSame([], $statement->unreadable);
        self::assertSame([
            ['b1', '2026-03-02', 4800, 'Erika Musterfrau', 'Beitrag'],
            ['b2', '2026-03-05', -1250, 'Hafenamt', 'Liegeplatz'],
        ], self::bookings($statement->bookings));
    }

    #[Test]
    public function IMP_01_PreviewShowsBookings(): void
    {
        $preview = $this->uploadAndFollow(self::twoBookings());

        self::assertStringContainsString('Zeilenformat des Beispielmoduls', $preview->filter('main')->text());
        self::assertCount(2, $preview->filter('[data-list-row]'));
        foreach ([['Erika Musterfrau', 'Beitrag', '02.03.2026', '48,00 €'], ['Hafenamt', 'Liegeplatz', '05.03.2026', '-12,50 €']] as $texts) {
            $row = self::rowText(self::listRow($texts[0], $preview));
            self::assertStringContainsString('Neu', $row);
            foreach ($texts as $text) {
                self::assertStringContainsString($text, $row);
            }
        }
    }

    #[Test]
    public function IMP_02_ParseBrokenLines(): void
    {
        $format = new LinesFormat();
        $content = implode("\n", [
            self::HEAD,
            'b1;2026-03-02;4800;Erika Musterfrau;Beitrag',
            'b3;2026-03-03;100;Hafenamt',
            '',
            ';2026-03-03;100;Hafenamt;Liegeplatz',
            str_repeat('x', 101) . ';2026-03-03;100;Hafenamt;Liegeplatz',
            'b4;2026-02-30;100;Hafenamt;Liegeplatz',
            'b5;2026-03-03;12,50;Hafenamt;Liegeplatz',
            'b2;2026-03-05;-1250;Hafenamt;Liegeplatz',
        ]) . "\n";
        $statement = $format->parse(self::importFile($content));

        self::assertSame(['b1', 'b2'], array_column(self::bookings($statement->bookings), 0));
        self::assertSame(
            [[3, 'lines.fields'], [5, 'lines.id'], [6, 'lines.id'], [7, 'lines.date'], [8, 'lines.amount']],
            array_map(static fn(UnreadableEntry $entry): array => [$entry->position, $entry->reason], $statement->unreadable),
        );

        $latin1 = self::HEAD . "\nb1;2026-03-02;4800;J\xFCrgen M\xFCller;Beitrag\n";
        try {
            $format->parse(self::importFile($latin1));
            self::fail('A file in ISO-8859-1 is read.');
        } catch (UnreadableFileException $refusal) {
            self::assertSame('lines.encoding', $refusal->reason);
        }
    }

    #[Test]
    public function IMP_02_PreviewReportsLine(): void
    {
        $preview = $this->uploadAndFollow(self::withBrokenLine());

        self::assertStringContainsString('Neu', self::rowText(self::listRow('Erika Musterfrau', $preview)));
        $row = self::rowText(self::listRow('umsaetze.csv #3', $preview));
        self::assertStringContainsString('Nicht lesbar', $row);
        self::assertStringContainsString('Das Datum ist kein gültiger Tag der Form JJJJ-MM-TT.', $row);
    }

    #[Test]
    public function IMP_03_KnownBookingRecognised(): void
    {
        $account = self::storeAccount();
        self::storeImportedBooking($account, 'b1');

        $preview = $this->uploadAndFollow(self::twoBookings(), $account->getId());

        self::assertStringContainsString('Bereits bekannt', self::rowText(self::listRow('Beitrag', $preview)));
        $new = self::rowText(self::listRow('Liegeplatz', $preview));
        self::assertStringContainsString('Neu', $new);
        self::assertStringNotContainsString('Bereits bekannt', $new);
    }

    #[Test]
    public function UI_04_PreviewIsGerman(): void
    {
        $preview = $this->uploadAndFollow(self::withBrokenLine(), profile: true);

        self::assertTextsAreGerman($this->client, 'example');
        $text = $preview->filter('main')->text();
        self::assertStringContainsString('Zeilenformat des Beispielmoduls', $text);
        self::assertStringContainsString('Das Datum ist kein gültiger Tag der Form JJJJ-MM-TT.', $text);
    }

    /** @return iterable<string, array{string, ImportRefusal|null}> key of the kind and why the import is refused, null: imported */
    public static function importKinds(): iterable
    {
        yield 'example' => ['example', null];
        yield 'bank' => [AccountKinds::BANK, null];
        yield 'cash' => [AccountKinds::CASH, ImportRefusal::NotImportable];
    }

    #[Test]
    #[DataProvider('importKinds')]
    public function KIND_01_ImportByKind(string $kind, ?ImportRefusal $refusal): void
    {
        $account = self::storeAccount('Testkonto', kind: $kind);
        self::actAs();
        $import = self::service(ImportService::class);

        $token = null;
        self::assertSame($refusal, self::importRefusalOf(static function () use ($import, $account, &$token): void {
            $token = $import->upload((int) $account->getId(), self::importFile(self::twoBookings()), 'umsaetze.csv');
        }));

        if ($refusal !== null) {
            self::assertSame(0, (int) self::connection()->fetchOne('SELECT COUNT(*) FROM finance__booking'));
            self::assertSame(0, (int) self::connection()->fetchOne('SELECT COUNT(*) FROM finance__intake'));

            return;
        }
        self::assertIsString($token);
        $import->commit($token);
        self::assertSame(['b1', 'b2'], self::connection()->fetchFirstColumn('SELECT external_id FROM finance__booking WHERE account_id = ? ORDER BY external_id', [$account->getId()]));
    }

    /** The file of IMP-01: the head line, two bookings with CRLF line ends and an empty line. */
    private static function twoBookings(): string
    {
        return implode("\r\n", [
            self::HEAD,
            'b1;2026-03-02;4800;Erika Musterfrau;Beitrag',
            'b2;2026-03-05;-1250;Hafenamt;Liegeplatz',
            '',
        ]) . "\r\n";
    }

    /** A good line 2 and a line 3 with a day that does not exist. */
    private static function withBrokenLine(): string
    {
        return self::HEAD . "\nb1;2026-03-02;4800;Erika Musterfrau;Beitrag\nb2;2026-02-30;-1250;Hafenamt;Liegeplatz\n";
    }

    /**
     * Uploads the content as umsaetze.csv on the import page of the account
     * (null: a new bank account) and follows the redirect to the preview.
     */
    private function uploadAndFollow(string $content, ?int $accountId = null, bool $profile = false): Crawler
    {
        $accountId ??= self::storeAccount()->getId();
        $page = $this->client->request('GET', '/finance/import?account=' . $accountId);
        $form = $page->filter('form')->reduce(static fn(Crawler $form): bool => $form->filter('input[type="file"]')->count() === 1)->form();
        $this->client->request($form->getMethod(), $form->getUri(), $form->getPhpValues(), ['file' => self::upload('umsaetze.csv', $content)]);
        self::assertResponseStatusCodeSame(303);
        if ($profile) {
            $this->client->enableProfiler();
        }
        $preview = $this->client->followRedirect();
        self::assertResponseStatusCodeSame(200);

        return $preview;
    }

    /** The text of the row with the spaces of a formatted amount as plain spaces. */
    private static function rowText(Crawler $row): string
    {
        return str_replace(["\u{a0}", "\u{202f}"], ' ', $row->text());
    }

    /**
     * @param list<IncomingBooking> $bookings
     *
     * @return list<array{string, string, int, string, string}>
     */
    private static function bookings(array $bookings): array
    {
        return array_map(static function (IncomingBooking $booking): array {
            self::assertNull($booking->valueOn);
            self::assertSame('', $booking->counterpartyAccount);

            return [$booking->externalId, $booking->bookedOn->format('Y-m-d'), $booking->amountCents, $booking->counterparty, $booking->purpose];
        }, $bookings);
    }
}
