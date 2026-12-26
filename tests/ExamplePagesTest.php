<?php

namespace Vereinshafen\Example\Tests;

use Closure;
use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Vereinshafen\Core\Schema\MigrationRunner;
use Vereinshafen\Core\Tests\Support\AdminFixture;
use Vereinshafen\Core\Tests\Support\GermanTexts;
use Vereinshafen\Core\Tests\Support\ModuleTestCase;

// The module's tests are not autoloaded; the shared trait is loaded here.
require_once __DIR__ . '/ExampleFixture.php';

#[SkipDatabaseRollback]
final class ExamplePagesTest extends ModuleTestCase
{
    use ExampleFixture;
    use GermanTexts;

    #[Test]
    public function UI_01_ModuleTextsAreGerman(): void
    {
        self::install(on: ['example']);
        $client = self::createClient();
        $runner = self::getContainer()->get(MigrationRunner::class);
        self::assertInstanceOf(MigrationRunner::class, $runner);
        $runner->migrate('example');
        AdminFixture::logIn($client);

        // Without a note the list shows its empty state.
        $client->enableProfiler();
        $page = $client->request('GET', '/example');
        self::assertResponseStatusCodeSame(200);
        self::assertCount(0, $page->filter('[data-list-row]'));
        self::assertTextsAreGerman($client, 'example');

        // With a note it shows its columns, and the page the message about saving.
        $field = $page->filter('[name="text"], [name$="[text]"]')->attr('name');
        self::assertNotNull($field);
        $client->submit($page->selectButton('Speichern')->form(), [$field => 'Steg streichen']);
        self::assertResponseRedirects('/example');
        $client->enableProfiler();
        $page = $client->followRedirect();
        self::assertResponseStatusCodeSame(200);
        self::assertStringContainsString('Steg streichen', $page->filter('[data-list-row]')->text());
        self::assertTextsAreGerman($client, 'example');
    }

    /** @return iterable<string, array{string, string|null, string, bool, int}> path, field to post or null for a GET, its value, logged in, expected status */
    public static function pages(): iterable
    {
        yield 'mail page' => ['/example/mail', null, '', true, 200];
        yield 'mail page, blank address' => ['/example/mail', 'recipient', '', true, 422];
        yield 'mail page, invalid address' => ['/example/mail', 'recipient', 'keine-adresse', true, 422];
        yield 'public page without login' => ['/example/about', null, '', false, 200];
        yield 'dashboard with the card and the menu' => ['/', null, '', true, 200];
        yield 'notes, empty note' => ['/example', 'text', '', true, 422];
        yield 'notes, note of 256 characters' => ['/example', 'text', str_repeat('a', 256), true, 422];
    }

    #[Test]
    #[DataProvider('pages')]
    public function UI_02_PagesAreGerman(string $path, ?string $field, string $value, bool $loggedIn, int $status): void
    {
        $client = self::startExample();
        self::storeNote('Steg streichen', new DateTimeImmutable('2026-03-05 18:30 UTC'));
        if (!$loggedIn) {
            $client->restart();
        }

        if ($field === null) {
            $client->enableProfiler();
            $client->request('GET', $path);
        } else {
            self::sendField($client, $path, $field, $value, profile: true);
        }

        self::assertResponseStatusCodeSame($status);
        self::assertPageIsGerman($client);
    }

    #[Test]
    public function UI_02_MailIsGerman(): void
    {
        $client = self::startExample();
        self::storeNote('Steg streichen', new DateTimeImmutable('2026-03-05 18:30 UTC'));

        self::sendField($client, '/example/mail', 'recipient', 'kasse@example.org');

        self::assertResponseStatusCodeSame(303);
        $outbox = self::outbox();
        self::assertCount(1, $outbox);
        self::assertSame('Notizen: 1', $outbox[0]['subject']);
        self::assertStringStartsWith('Hier sind die Beispielnotizen (1):', $outbox[0]['body']);
    }

    /** @return iterable<string, array{Closure(KernelBrowser): void}> opens the page with the profiler on and checks the named text */
    public static function newExamples(): iterable
    {
        yield 'settings card' => [static function (KernelBrowser $client): void {
            $client->enableProfiler();
            $page = $client->request('GET', '/system/settings');
            self::assertResponseStatusCodeSame(200);
            self::assertStringContainsString('Beispielmodul', $page->text());
        }];
        yield 'login page with the link' => [static function (KernelBrowser $client): void {
            $client->restart();
            $client->enableProfiler();
            $page = $client->request('GET', '/login');
            self::assertResponseStatusCodeSame(200);
            self::assertStringContainsString('Über das Beispielmodul', $page->text());
        }];
        yield 'notes with a file' => [static function (KernelBrowser $client): void {
            self::postNote($client, 'Protokoll', self::upload('Protokoll März.pdf', "\x00\xffProtokoll"));
            self::assertResponseRedirects('/example');
            $client->enableProfiler();
            $page = $client->followRedirect();
            self::assertResponseStatusCodeSame(200);
            self::assertCount(1, $page->filter('a[href^="/example/file/"]'));
            self::assertStringContainsString('Datei', $page->filter('table, [data-list-row]')->text());
        }];
        yield 'notes after a refused file of 1 MB and one byte' => [static function (KernelBrowser $client): void {
            $page = $client->request('GET', '/example');
            self::assertResponseStatusCodeSame(200);
            $form = $page->filter('[name="file"]')->closest('form');
            self::assertNotNull($form, '/example has no form with the upload "file".');
            $form = $form->form();
            $text = $page->filter('[name="text"], [name$="[text]"]')->attr('name');
            self::assertNotNull($text);
            $form[$text] = 'Protokoll';
            $form['file'] = self::upload('gross.pdf', str_repeat('a', 1_048_577))->getPathname();
            // postNote() sends the form after its own GET, which uses up the profiler of the next request.
            $client->enableProfiler();
            $page = $client->submit($form);
            self::assertResponseStatusCodeSame(422);
            self::assertStringContainsString('Die Datei darf höchstens 1 MB groß sein.', $page->text());
        }];
        yield 'new role with the right' => [static function (KernelBrowser $client): void {
            $client->enableProfiler();
            $page = $client->request('GET', '/system/roles/new');
            self::assertResponseStatusCodeSame(200);
            self::assertStringContainsString('Beispielmodul einstellen', $page->text());
        }];
        yield 'public page with the logo' => [static function (KernelBrowser $client): void {
            $client->enableProfiler();
            $page = $client->request('GET', '/example/about');
            self::assertResponseStatusCodeSame(200);
            self::assertCount(1, $page->filter('img[alt="Logo von Vereinshafen"]'));
        }];
    }

    /** @param Closure(KernelBrowser): void $open */
    #[Test]
    #[DataProvider('newExamples')]
    public function UI_04_NewExamplesAreGerman(Closure $open): void
    {
        $client = self::startExample();

        $open($client);

        self::assertPageIsGerman($client);
    }
}
