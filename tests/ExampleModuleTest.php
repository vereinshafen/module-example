<?php

namespace Vereinshafen\Example\Tests;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Vereinshafen\Example\Entity\Note;
use Vereinshafen\Mail\Mailer;
use Vereinshafen\Mail\Model\MailSettings;
use Vereinshafen\Settings\Settings;
use Vereinshafen\Tests\LoggedIn;

/** Runs in the core, in which the module is enabled: scripts/check-module of the core. */
final class ExampleModuleTest extends WebTestCase
{
    use LoggedIn;

    private KernelBrowser $client;

    /** Starts with empty tables, logged in as the administrator, who holds every right. */
    protected function setUp(): void
    {
        $this->client = self::administratorClient();
        $connection = self::getContainer()->get(Connection::class);
        foreach (['example_note', 'setting', 'scheduled_task'] as $table) {
            $connection->createQueryBuilder()->delete($table)->executeStatement();
        }
    }

    public function testNOTE_01_MenuLeadsToNotesNewestFirst(): void
    {
        self::storeNote('Boot streichen', '-2 days');
        $this->client->request('GET', '/');

        $this->client->clickLink('Notizen');
        $this->addNote('Steg prüfen');

        self::assertSelectorTextContains('.alert-success', 'Die Notiz ist gespeichert.');
        $texts = $this->client->getCrawler()->filter('table td:last-child')->extract(['_text']);
        self::assertSame(['Steg prüfen', 'Boot streichen'], $texts);
    }

    public function testNOTE_02_EmptyNoteRefused(): void
    {
        $this->client->request('GET', '/example/notes');

        $this->client->submitForm('Hinzufügen', ['note[text]' => '']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextSame('form[name="note"] .invalid-feedback', 'Schreib einen Text in die Notiz.');
        self::assertSelectorTextContains('table', 'Es gibt noch keine Notizen.');
    }

    public function testNOTE_03_DashboardShowsNewestThree(): void
    {
        self::storeNote('Alte Notiz', '-4 days');
        self::storeNote('Boot streichen', '-3 days');
        self::storeNote('Steg prüfen', '-2 days');
        self::storeNote('Tor schließen', '-1 day');

        $this->client->request('GET', '/');

        $entries = $this->client->getCrawler()->filter('.card:contains("Notizen") .list-group-item')
            ->each(static fn ($entry) => $entry->text());
        self::assertCount(3, $entries);
        $expected = [['Tor schließen', '-1 day'], ['Steg prüfen', '-2 days'], ['Boot streichen', '-3 days']];
        foreach ($expected as $i => [$text, $createdAt]) {
            self::assertStringContainsString($text, $entries[$i]);
            self::assertStringContainsString((new DateTimeImmutable($createdAt))->format('d.m.Y'), $entries[$i]);
        }
        self::assertSelectorTextNotContains('.card:contains("Notizen")', 'Alte Notiz');
        $this->client->clickLink('Alle Notizen ansehen');
        self::assertRouteSame('example_notes');
    }

    public function testNOTE_03_DashboardWithoutNotes(): void
    {
        $this->client->request('GET', '/');

        self::assertSelectorTextContains('.card:contains("Notizen")', 'Es gibt noch keine Notizen.');
    }

    public function testNOTE_04_NewNoteMailedToAddressOfSettings(): void
    {
        // An address of its own for every run, so that only this mail is found.
        $recipient = uniqid('notiz-') . '@example.org';
        self::storeMailServer();
        $form = $this->client->request('GET', '/settings')->filter('form[name="example"]')->form();
        $this->client->submit($form, ['example[recipient]' => $recipient]);

        $this->client->request('GET', '/example/notes');
        $this->addNote('Steg prüfen');

        self::assertAnySelectorTextContains('.alert-success', $recipient);
        $url = 'http://mailpit:8025/api/v1/search?query=' . urlencode('to:' . $recipient);
        $mails = json_decode((string) file_get_contents($url), true)['messages'];
        self::assertSame(['Neue Notiz'], array_column($mails, 'Subject'));
        self::assertSame('Steg prüfen', trim($mails[0]['Snippet']));
    }

    public function testNOTE_04_NothingSentWithoutAddress(): void
    {
        $this->client->request('GET', '/example/notes');

        // Without a mail server every attempt to send would show an error.
        $this->addNote('Steg prüfen');

        self::assertSelectorCount(1, '.alert');
        self::assertSelectorTextContains('.alert-success', 'Die Notiz ist gespeichert.');
    }

    public function testNOTE_04_FailedMailLeavesNoteSaved(): void
    {
        self::getContainer()->get(Settings::class)->set('example.recipient', 'vorstand@example.org');
        $this->client->request('GET', '/example/notes');

        $this->addNote('Steg prüfen');

        self::assertSelectorTextContains('.alert-danger', 'vorstand@example.org');
        self::assertSelectorTextContains('table', 'Steg prüfen');
    }

    public function testNOTE_05_NotesOlderThanAYearDeleted(): void
    {
        self::storeNote('Alt', '-1 year -1 day');
        self::storeNote('Neu', '-1 year +1 day');

        $this->runCommand('app:cron');

        self::assertSame("Neu\n", $this->runCommand('example:notes'));
    }

    public function testNOTE_06_CommandListsNotes(): void
    {
        self::storeNote('Boot streichen', '-2 days');

        self::assertSame("Boot streichen\n", $this->runCommand('example:notes'));
    }

    public function testNOTE_07_ListenerAddsHeader(): void
    {
        $this->client->request('GET', '/');

        self::assertResponseHeaderSame('X-Example', 'yes');
    }

    public function testNOTE_08_EntryAndBlockHiddenWithoutRight(): void
    {
        self::storeNote('Boot streichen', '-2 days');
        $this->client->loginUser(self::createUser('user@example.org', false, self::PASSWORD));

        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('a:contains("Notizen")');
        self::assertSelectorNotExists('.card:contains("Notizen")');
    }

    public function testNOTE_08_PageRefusedWithoutRight(): void
    {
        $this->client->loginUser(self::createUser('user@example.org', false, self::PASSWORD));

        $this->client->request('GET', '/example/notes');

        self::assertResponseStatusCodeSame(403);
    }

    public function testNOTE_11_LongNoteWithLinesListed(): void
    {
        $first = trim(str_repeat('Boot streichen. ', 20));
        $second = 'Steg pruefen';
        $this->client->request('GET', '/example/notes');

        $this->addNote($first . "\n" . $second);

        self::assertSame($first . "<br>\n" . $second, $this->listedText());
    }

    public function testNOTE_11_ListStaysEscaped(): void
    {
        self::storeNote("Der <b>Steg</b>\nist nass", '-1 day');

        $this->client->request('GET', '/example/notes');

        self::assertSelectorNotExists('table td b');
        self::assertSame("Der &lt;b&gt;Steg&lt;/b&gt;<br>\nist nass", $this->listedText());
    }

    public function testNOTE_11_CommandPrintsLines(): void
    {
        self::storeNote("Boot streichen\nSteg prüfen", '-1 day');

        self::assertSame("Boot streichen\nSteg prüfen\n", $this->runCommand('example:notes'));
    }

    public function testNOTE_11_MailCarriesLines(): void
    {
        // An address of its own for every run, so that only this mail is found.
        $recipient = uniqid('notiz-') . '@example.org';
        self::storeMailServer();
        self::getContainer()->get(Settings::class)->set('example.recipient', $recipient);
        $this->client->request('GET', '/example/notes');

        $this->addNote("Boot streichen\nSteg prüfen");

        $url = 'http://mailpit:8025/api/v1/search?query=' . urlencode('to:' . $recipient);
        $mails = json_decode((string) file_get_contents($url), true)['messages'];
        self::assertCount(1, $mails);
        $mail = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/message/' . $mails[0]['ID']), true);
        self::assertSame("Boot streichen\nSteg prüfen", trim(str_replace("\r\n", "\n", $mail['Text'])));
    }

    private function addNote(string $text): void
    {
        $this->client->submitForm('Hinzufügen', ['note[text]' => $text]);
        self::assertResponseRedirects('/example/notes');
        $this->client->followRedirect();
    }

    /** The markup of the text of the one note in the list. */
    private function listedText(): string
    {
        return trim($this->client->getCrawler()->filter('table td:last-child')->html());
    }

    private function runCommand(string $name): string
    {
        $tester = new CommandTester((new Application($this->client->getKernel()))->find($name));
        $tester->execute([]);
        $tester->assertCommandIsSuccessful();

        return $tester->getDisplay();
    }

    private static function storeNote(string $text, string $createdAt): void
    {
        self::entityManager()->persist(new Note($text, new DateTimeImmutable($createdAt)));
        self::entityManager()->flush();
    }

    private static function storeMailServer(): void
    {
        $mailSettings = new MailSettings();
        $mailSettings->host = 'mailpit';
        $mailSettings->port = 1025;
        $mailSettings->sender = 'vorstand@example.org';
        $mailSettings->verifyCertificate = false;
        self::getContainer()->get(Mailer::class)->saveSettings($mailSettings);
    }

    private static function entityManager(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }
}
