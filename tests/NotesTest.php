<?php

namespace Vereinshafen\Example\Tests;

use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\DomCrawler\Form;
use Vereinshafen\Core\Tests\Support\ModuleTestCase;

// The module's tests are not autoloaded; the shared trait is loaded here.
require_once __DIR__ . '/ExampleFixture.php';

#[SkipDatabaseRollback]
final class NotesTest extends ModuleTestCase
{
    use ExampleFixture;

    /** @return iterable<string, array{string, string, string}> method, path, selector of the field to fill */
    public static function pages(): iterable
    {
        yield 'GET /example' => ['GET', '/example', '[name="text"], [name$="[text]"]'];
        yield 'POST /example' => ['POST', '/example', '[name="text"], [name$="[text]"]'];
        yield 'GET /example/mail' => ['GET', '/example/mail', '[name="recipient"], [name$="[recipient]"]'];
        yield 'POST /example/mail' => ['POST', '/example/mail', '[name="recipient"], [name$="[recipient]"]'];
    }

    #[Test]
    #[DataProvider('pages')]
    public function MOD_03_PagesRefusedWithoutTheRight(string $method, string $path, string $field): void
    {
        $client = self::startExample();
        $user = self::user($client, 'member:1', false);

        if ($method === 'GET') {
            self::asUser($client, $user, static fn() => $client->request('GET', $path));
        } else {
            // The form as the administrator gets it, sent by the user without the right.
            $form = self::formWith($client->request('GET', $path), $field);
            $name = $client->getCrawler()->filter($field)->attr('name');
            self::assertNotNull($name);
            $form[$name] = str_contains($field, 'recipient') ? 'kasse@example.org' : 'Steg streichen';
            self::asUser($client, $user, static fn() => $client->submit($form));
        }

        self::assertResponseStatusCodeSame(403);
        self::assertSame([], self::notes());
        self::assertSame([], self::outbox());
    }

    #[Test]
    public function NOTE_02_EmptyListSaysSo(): void
    {
        $client = self::startExample();

        $page = $client->request('GET', '/example');

        self::assertResponseStatusCodeSame(200);
        self::assertCount(0, $page->filter('[data-list-row]'));
        self::assertStringContainsString('Noch keine Notizen.', $page->text());
    }

    /** @return iterable<string, array{string, string|null}> text, expected message (null: stored) */
    public static function noteTexts(): iterable
    {
        yield 'empty' => ['', 'Bitte eine Notiz eingeben.'];
        yield '256 characters' => [str_repeat('x', 256), 'Die Notiz darf höchstens 255 Zeichen lang sein.'];
        yield '255 characters' => [str_repeat('x', 255), null];
    }

    #[Test]
    #[DataProvider('noteTexts')]
    public function NOTE_03_EmptyOrLongNoteRefused(string $text, ?string $message): void
    {
        $client = self::startExample();
        $page = self::sendField($client, '/example', 'text', $text);

        if ($message === null) {
            self::assertResponseRedirects('/example', 303);
            self::assertSame([$text], self::notes());
        } else {
            self::assertResponseStatusCodeSame(422);
            self::assertStringContainsString($message, $page->text());
            self::assertSame([], self::notes());
        }
    }

    #[Test]
    public function NOTE_04_NewestFirst(): void
    {
        $client = self::startExample();
        self::storeNote('Boot kranen', new DateTimeImmutable('2026-02-10 09:00 UTC'));
        self::storeNote('Steg streichen', new DateTimeImmutable('2026-03-05 18:30 UTC'));
        self::storeNote('Segel flicken', new DateTimeImmutable('2026-01-20 12:00 UTC'));

        $page = $client->request('GET', '/example');

        self::assertResponseStatusCodeSame(200);
        self::assertSame(['Steg streichen', 'Boot kranen', 'Segel flicken'], self::listed($page, ['Boot kranen', 'Steg streichen', 'Segel flicken']));
    }

    #[Test]
    public function NOTE_05_SearchByText(): void
    {
        $client = self::startExample();
        $texts = ['Steg streichen', 'Boot kranen', 'Neuer Stegbelag'];
        foreach ($texts as $i => $text) {
            self::storeNote($text, new DateTimeImmutable(sprintf('2026-01-%02d 10:00 UTC', $i + 1)));
        }

        $page = $client->request('GET', '/example?q=sTEg');

        self::assertResponseStatusCodeSame(200);
        $found = self::listed($page, $texts);
        sort($found);
        self::assertSame(['Neuer Stegbelag', 'Steg streichen'], $found);
    }

    /** @return iterable<string, array{string, list<string>}> sort parameter, expected order */
    public static function sorts(): iterable
    {
        yield 'text' => ['text', ['Anker', 'Boje', 'Cockpit']];
        yield '-text' => ['-text', ['Cockpit', 'Boje', 'Anker']];
        yield 'createdAt' => ['createdAt', ['Boje', 'Cockpit', 'Anker']];
        yield '-createdAt' => ['-createdAt', ['Anker', 'Cockpit', 'Boje']];
    }

    /** @param list<string> $expected */
    #[Test]
    #[DataProvider('sorts')]
    public function NOTE_06_SortByTextAndDate(string $sort, array $expected): void
    {
        $client = self::startExample();
        self::storeNote('Cockpit', new DateTimeImmutable('2026-02-01 10:00 UTC'));
        self::storeNote('Anker', new DateTimeImmutable('2026-03-01 10:00 UTC'));
        self::storeNote('Boje', new DateTimeImmutable('2026-01-01 10:00 UTC'));

        $page = $client->request('GET', '/example?sort=' . urlencode($sort));

        self::assertResponseStatusCodeSame(200);
        self::assertSame($expected, self::listed($page, ['Anker', 'Boje', 'Cockpit']));
    }

    #[Test]
    public function CTRL_01_CounterControllerDelivered(): void
    {
        $client = self::startExample();
        $script = __DIR__ . '/../assets/controllers/example/counter_controller.js';
        $key = '/assets/example/controllers/example/counter_controller.js';

        $page = $client->request('GET', '/example');

        self::assertResponseStatusCodeSame(200);
        $form = $page->filter('form[data-controller="example--counter"]');
        self::assertCount(1, $form, 'No form carries the controller example--counter.');
        self::assertSame('255', $form->attr('data-example--counter-max-value'));
        $field = $form->filter('[data-example--counter-target="field"]');
        self::assertCount(1, $field, 'The form has not exactly one field target.');
        self::assertMatchesRegularExpression('/^(text|.*\[text\])$/', (string) $field->attr('name'));

        $map = json_decode($page->filter('script[type="importmap"]')->text(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($map);
        self::assertIsArray($map['imports'] ?? null);
        self::assertArrayHasKey($key, $map['imports'], 'The import map does not name the controller.');
        $url = $map['imports'][$key];
        self::assertIsString($url);

        $client->request('GET', $url);
        self::assertResponseStatusCodeSame(200);
        self::assertFileExists($script);
        self::assertSame(file_get_contents($script), $client->getInternalResponse()->getContent());
    }

    private static function formWith(Crawler $page, string $field): Form
    {
        self::assertResponseStatusCodeSame(200);
        $form = $page->filter($field)->closest('form');
        self::assertNotNull($form, 'The page has no form with the field.');

        return $form->form();
    }

    /**
     * The known note texts the list rows show, in the order of the rows.
     *
     * @param list<string> $texts
     *
     * @return list<string>
     */
    private static function listed(Crawler $page, array $texts): array
    {
        $listed = [];
        foreach ($page->filter('[data-list-row]') as $row) {
            $shown = array_values(array_filter($texts, static fn(string $text): bool => str_contains((string) $row->textContent, $text)));
            self::assertCount(1, $shown, 'A list row does not show exactly one known note.');
            $listed[] = $shown[0];
        }

        return $listed;
    }

    /** @return list<string> the texts of all stored notes, by id */
    private static function notes(): array
    {
        return array_map(strval(...), self::connection()->fetchFirstColumn('SELECT text FROM example__note ORDER BY id'));
    }
}
