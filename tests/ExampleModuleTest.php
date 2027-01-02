<?php

namespace Vereinshafen\Example\Tests;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Vereinshafen\Area\Entity\Area;
use Vereinshafen\Example\Entity\Note;
use Vereinshafen\Settings\Settings;
use Vereinshafen\Tests\ChangesEnvironment;
use Vereinshafen\Tests\LoggedIn;

/** Runs in the core, in which the module is enabled: scripts/check-module of the core. */
final class ExampleModuleTest extends WebTestCase
{
    use ChangesEnvironment;
    use LoggedIn;

    private KernelBrowser $client;

    /** The area in which storeNote() stores unless it is given another. */
    private static Area $area;

    /** Starts with empty tables, logged in as the administrator, who holds every right, and the area "Verein". */
    protected function setUp(): void
    {
        $this->client = self::administratorClient();
        $connection = self::getContainer()->get(Connection::class);
        foreach (['example_note', 'setting', 'scheduled_task'] as $table) {
            $connection->createQueryBuilder()->delete($table)->executeStatement();
        }
        self::$area = self::createArea('Verein');
    }

    /** The login of the next test empties the table area, to which the notes refer. */
    protected function tearDown(): void
    {
        self::getContainer()->get(Connection::class)->createQueryBuilder()->delete('example_note')->executeStatement();
        parent::tearDown();
    }

    public function testNOTE_01_MenuLeadsToNotesNewestFirst(): void
    {
        self::storeNote('Boot streichen', '-2 days');
        $this->client->request('GET', '/');

        $this->client->clickLink('Notizen');
        $this->addNote('Steg prüfen');

        self::assertSelectorTextContains('.alert-success', 'Die Notiz ist gespeichert.');
        $texts = $this->client->getCrawler()->filter('table td:nth-child(3)')->extract(['_text']);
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
        $card = $this->client->request('GET', '/settings')->filter('.card:contains("Notizen")');
        $this->client->submit($card->selectButton('Speichern')->form(), ['example[recipient]' => $recipient]);

        $this->client->request('GET', '/example/notes');
        $this->addNote('Steg prüfen');

        self::assertAnySelectorTextContains('.alert-success', $recipient);
        $mails = self::mailsTo($recipient);
        self::assertSame(['Neue Notiz'], array_column($mails, 'Subject'));
        self::assertSame('Steg prüfen', trim($mails[0]['Snippet']));
    }

    public function testNOTE_04_NothingSentWithoutAddress(): void
    {
        $this->client->request('GET', '/example/notes');

        // Every attempt to send would show a second message.
        $this->addNote('Steg prüfen');

        self::assertSelectorCount(1, '.alert');
        self::assertSelectorTextContains('.alert-success', 'Die Notiz ist gespeichert.');
    }

    public function testNOTE_04_FailedMailLeavesNoteSaved(): void
    {
        $this->setEnvironmentVariable('MAIL_HOST', null);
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
        self::getContainer()->get(Settings::class)->set('example.recipient', $recipient);
        $this->client->request('GET', '/example/notes');

        $this->addNote("Boot streichen\nSteg prüfen");

        $mails = self::mailsTo($recipient);
        self::assertCount(1, $mails);
        $mail = json_decode((string) file_get_contents('http://mailpit:8025/api/v1/message/' . $mails[0]['ID']), true);
        self::assertSame("Boot streichen\nSteg prüfen", trim(str_replace("\r\n", "\n", $mail['Text'])));
    }

    public function testNOTE_09_ListShowsOnlyNotesOfOwnAreas(): void
    {
        $youth = self::createArea('Jugend');
        self::storeNote('Zeltlager planen', '-1 day', $youth);
        self::storeNote('Grill bestellen', '-1 day', self::createArea('Sommerfest'));
        $this->loginAreaUser($youth);

        $this->client->request('GET', '/example/notes');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('table tr:contains("Zeltlager planen")', 'Jugend');
        self::assertSelectorTextNotContains('table', 'Grill bestellen');
        self::assertSelectorTextNotContains('table', 'Sommerfest');
    }

    public function testNOTE_09_ListIncludesArchivedArea(): void
    {
        $youth = self::createArea('Jugend');
        $archived = self::createArea('Sommerfest 2025', true);
        self::storeNote('Abrechnung ablegen', '-1 day', $archived);
        $this->loginAreaUser($youth, $archived);

        $this->client->request('GET', '/example/notes');

        $row = 'table tr:contains("Abrechnung ablegen")';
        self::assertSelectorTextContains($row, 'Sommerfest 2025');
        self::assertSelectorTextSame($row . ' .badge', 'archiviert');
    }

    public function testNOTE_09_FormOffersOpenAreasWithRight(): void
    {
        $youth = self::createArea('Jugend');
        self::createArea('Sommerfest');
        $archived = self::createArea('Sommerfest 2025', true);
        $this->loginAreaUser($youth, $archived);

        $this->client->request('GET', '/example/notes');

        $choices = $this->client->getCrawler()->filter('select[name="note[area]"] option:not([value=""])')
            ->extract(['_text']);
        self::assertSame(['Jugend'], array_map('trim', $choices));
    }

    public function testNOTE_09_NewNoteStoredInChosenArea(): void
    {
        $youth = self::createArea('Jugend');
        $this->client->request('GET', '/example/notes');

        $this->addNote('Zeltlager planen', $youth);

        $notes = self::storedNotes();
        self::assertCount(1, $notes);
        self::assertSame('Jugend', $notes[0]->getArea()->getName());
        self::assertSelectorTextContains('table tr:contains("Zeltlager planen")', 'Jugend');
    }

    public function testNOTE_09_ForeignAreaRefused(): void
    {
        $youth = self::createArea('Jugend');
        $festival = self::createArea('Sommerfest');
        $this->loginAreaUser($youth);
        $crawler = $this->client->request('GET', '/example/notes');

        $form = $crawler->selectButton('Hinzufügen')->form();
        $form->disableValidation();
        $this->client->submit($form, ['note[area]' => (string) $festival->getId(), 'note[text]' => 'Grill bestellen']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('select[name="note[area]"].is-invalid');
        self::assertSame([], self::storedNotes());
    }

    public function testNOTE_09_HintWithoutOpenArea(): void
    {
        $this->loginAreaUser(self::createArea('Sommerfest 2025', true));

        $this->client->request('GET', '/example/notes');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Du hast in keinem offenen Bereich das Recht, Notizen anzulegen.');
        self::assertSelectorNotExists('form[name="note"]');
    }

    public function testNOTE_09_DashboardShowsOnlyOwnAreas(): void
    {
        $youth = self::createArea('Jugend');
        $archived = self::createArea('Sommerfest 2025', true);
        self::storeNote('Zeltlager planen', '-1 day', $youth);
        self::storeNote('Abrechnung ablegen', '-2 days', $archived);
        self::storeNote('Grill bestellen', '-1 day', self::createArea('Sommerfest'));
        $this->loginAreaUser($youth, $archived);

        $this->client->request('GET', '/');

        $block = '.card:contains("Notizen")';
        self::assertSelectorTextContains($block, 'Zeltlager planen');
        self::assertSelectorTextContains($block, 'Abrechnung ablegen');
        self::assertSelectorTextNotContains($block, 'Grill bestellen');
    }

    public function testNOTE_09_CommandAndTaskCoverAllAreas(): void
    {
        $youth = self::createArea('Jugend');
        $festival = self::createArea('Sommerfest');
        self::storeNote('Alt Jugend', '-1 year -1 day', $youth);
        self::storeNote('Alt Sommerfest', '-1 year -1 day', $festival);
        self::storeNote('Neu Jugend', '-1 day', $youth);
        self::storeNote('Neu Sommerfest', '-1 day', $festival);

        $this->runCommand('app:cron');

        $lines = explode("\n", trim($this->runCommand('example:notes')));
        sort($lines);
        self::assertSame(['Neu Jugend', 'Neu Sommerfest'], $lines);
    }

    public function testNOTE_09_MailOnNoteOfAreaUser(): void
    {
        // An address of its own for every run, so that only this mail is found.
        $recipient = uniqid('notiz-') . '@example.org';
        self::getContainer()->get(Settings::class)->set('example.recipient', $recipient);
        $youth = self::createArea('Jugend');
        $this->loginAreaUser($youth);
        $this->client->request('GET', '/example/notes');

        $this->addNote('Zeltlager planen', $youth);

        $mails = self::mailsTo($recipient);
        self::assertSame(['Neue Notiz'], array_column($mails, 'Subject'));
        self::assertSame('Zeltlager planen', trim($mails[0]['Snippet']));
    }

    public function testNOTE_10_DeleteAfterDialog(): void
    {
        $youth = self::createArea('Jugend');
        $note = self::storeNote('Zeltlager planen', '-2 days', $youth);
        $this->loginAreaUser($youth);
        $crawler = $this->client->request('GET', '/example/notes');

        $button = $crawler->filter('table tr:contains("Zeltlager planen") [data-bs-toggle="modal"]');
        self::assertSame('Löschen', trim($button->text()));
        $dialog = $crawler->filter((string) $button->attr('data-bs-target'));
        self::assertStringContainsString($note->getCreatedAt()->format('d.m.Y'), $dialog->text());
        self::assertStringContainsString('Jugend', $dialog->text());
        $this->client->submit($dialog->filter(self::deleteForm($note))->form());

        self::assertResponseRedirects('/example/notes');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Die Notiz ist gelöscht.');
        self::assertSame([], self::storedNotes());
    }

    public function testNOTE_10_NoteOfForeignAreaRefused(): void
    {
        $youth = self::createArea('Jugend');
        $own = self::storeNote('Zeltlager planen', '-1 day', $youth);
        $foreign = self::storeNote('Grill bestellen', '-1 day', self::createArea('Sommerfest'));
        $this->loginAreaUser($youth);
        $crawler = $this->client->request('GET', '/example/notes');
        $token = $crawler->filter(self::deleteForm($own) . ' input[name="_token"]')->attr('value');

        $this->client->request('POST', '/example/notes/' . $foreign->getId() . '/delete', ['_token' => $token]);

        self::assertResponseStatusCodeSame(403);
        self::assertCount(2, self::storedNotes());
    }

    public function testNOTE_10_InvalidTokenDeletesNothing(): void
    {
        $note = self::storeNote('Zeltlager planen', '-1 day');

        $this->client->request('POST', '/example/notes/' . $note->getId() . '/delete', ['_token' => 'falsch']);

        self::assertResponseRedirects('/example/notes');
        $this->client->followRedirect();
        self::assertSelectorTextContains(
            '.alert-danger',
            'Die Notiz wurde nicht gelöscht. Bitte versuche es noch einmal.'
        );
        self::assertCount(1, self::storedNotes());
    }

    /** Adds the note in the given area, or in the one the form offers first. */
    private function addNote(string $text, ?Area $area = null): void
    {
        $fields = ['note[text]' => $text];
        if ($area !== null) {
            $fields['note[area]'] = (string) $area->getId();
        }
        $this->client->submitForm('Hinzufügen', $fields);
        self::assertResponseRedirects('/example/notes');
        $this->client->followRedirect();
    }

    /** The markup of the text of the one note in the list. */
    private function listedText(): string
    {
        return trim($this->client->getCrawler()->filter('table td:nth-child(3)')->html());
    }

    private function runCommand(string $name): string
    {
        $tester = new CommandTester((new Application($this->client->getKernel()))->find($name));
        $tester->execute([]);
        $tester->assertCommandIsSuccessful();

        return $tester->getDisplay();
    }

    /** Logs the client in as a user holding a role with the right example.notes in these areas only. */
    private function loginAreaUser(Area ...$areas): void
    {
        $user = self::createUser('jugend@example.org', false, self::PASSWORD);
        $role = self::createRole('Jugendleitung', ['example.notes']);
        foreach ($areas as $area) {
            self::grantRole($role, $user, $area);
        }
        $this->client->loginUser($user);
    }

    /** The selector of the form that deletes the note. */
    private static function deleteForm(Note $note): string
    {
        return 'form[action="/example/notes/' . $note->getId() . '/delete"]';
    }

    /** Stores the note in the given area, or in "Verein". */
    private static function storeNote(string $text, string $createdAt, ?Area $area = null): Note
    {
        // The area may come from an earlier request, whose entity manager is gone.
        $reference = self::entityManager()->getReference(Area::class, ($area ?? self::$area)->getId());
        assert($reference !== null);
        $note = new Note($reference, $text, new DateTimeImmutable($createdAt));
        self::entityManager()->persist($note);
        self::entityManager()->flush();

        return $note;
    }

    /** @return list<Note> the notes as the database holds them now */
    private static function storedNotes(): array
    {
        self::entityManager()->clear();

        return self::entityManager()->getRepository(Note::class)->findAll();
    }

    /** @return list<array<string, mixed>> the mails Mailpit holds for the address */
    private static function mailsTo(string $recipient): array
    {
        $url = 'http://mailpit:8025/api/v1/search?query=' . urlencode('to:' . $recipient);

        return json_decode((string) file_get_contents($url), true)['messages'];
    }

    private static function entityManager(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }
}
