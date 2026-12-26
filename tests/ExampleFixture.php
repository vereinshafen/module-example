<?php

namespace Vereinshafen\Example\Tests;

use DateTimeImmutable;
use DateTimeZone;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Profiler\Profile;
use Symfony\Component\Translation\DataCollector\TranslationDataCollector;
use Symfony\Component\Translation\DataCollectorTranslator;
use Symfony\Component\VarDumper\Cloner\Data;
use Vereinshafen\Core\Schema\MigrationRunner;
use Vereinshafen\Core\Security\Admin;
use Vereinshafen\Core\Tests\Support\AccessFixture;
use Vereinshafen\Core\Tests\Support\AdminFixture;
use Vereinshafen\Core\Tests\Support\ModuleTestCase;
use Vereinshafen\Core\Tests\Support\TestPrincipal;
use Vereinshafen\Example\ExampleModule;

/**
 * For test cases on ModuleTestCase with #[SkipDatabaseRollback]:
 * the example module installed and migrated, the administrator logged in.
 *
 * @phpstan-require-extends ModuleTestCase
 */
trait ExampleFixture
{
    private static ?Admin $exampleAdmin = null;

    /** Installs `example` (and the further module ids), migrates them in order, logs in the administrator; returns the client. */
    protected static function startExample(string ...$alsoOn): KernelBrowser
    {
        $modules = array_values(array_unique(['example', ...$alsoOn]));
        self::install(on: $modules);
        $client = self::createClient();
        $runner = self::getContainer()->get(MigrationRunner::class);
        self::assertInstanceOf(MigrationRunner::class, $runner);
        foreach ($modules as $module) {
            $runner->migrate($module);
        }
        self::$exampleAdmin = AdminFixture::logIn($client);

        return $client;
    }

    /**
     * Stores a note with this creation time directly in example__note, converted to
     * PHP's default time zone as the entity stores it; returns its id.
     */
    protected static function storeNote(string $text, DateTimeImmutable $createdAt): int
    {
        $local = $createdAt->setTimezone(new DateTimeZone(date_default_timezone_get()));
        $connection = self::connection();
        $connection->insert('example__note', ['text' => $text, 'created_at' => $local->format('Y-m-d H:i:s')]);

        return (int) $connection->lastInsertId();
    }

    /**
     * An account other than the administrator with the key $key (e.g. "member:1");
     * with $withRight it is granted, for all areas, a role holding only ExampleModule::USE.
     *
     * @param non-empty-string $key
     */
    protected static function user(KernelBrowser $client, string $key, bool $withRight): TestPrincipal
    {
        if ($withRight) {
            $container = $client->getContainer();
            $role = AccessFixture::role($container, 'Notizen ' . $key, [ExampleModule::USE]);
            AccessFixture::grant($container, $role, $key, null);
        }

        return new TestPrincipal($key);
    }

    /**
     * Runs $request as $user: logs the administrator in again, then TestPrincipal::during().
     *
     * @param callable(): mixed $request
     */
    protected static function asUser(KernelBrowser $client, TestPrincipal $user, callable $request): void
    {
        self::assertNotNull(self::$exampleAdmin, 'startExample() logs the administrator in first.');
        $client->loginUser(self::$exampleAdmin, AdminFixture::FIREWALL);
        $user->during($client, $request);
    }

    /** @return list<array{recipient: string, subject: string, body: string}> every mail in core__mail_message, oldest first */
    protected static function outbox(): array
    {
        $mails = [];
        foreach (self::connection()->fetchAllAssociative('SELECT recipient, subject, body FROM core__mail_message ORDER BY id') as $mail) {
            $mails[] = ['recipient' => (string) $mail['recipient'], 'subject' => (string) $mail['subject'], 'body' => (string) $mail['body']];
        }

        return $mails;
    }

    /**
     * The index of the one line among $lines that holds $text; fails unless exactly one does.
     *
     * @param list<string> $lines
     */
    protected static function lineWith(array $lines, string $text): int
    {
        $found = array_keys(array_filter($lines, static fn(string $line): bool => str_contains($line, $text)));
        self::assertCount(1, $found, sprintf('"%s" is not on exactly one line.', $text));

        return $found[0];
    }

    /**
     * Opens the page, fills $value into the field $field (named "$field" or "...[$field]") of its form
     * and sends that form; with $profile the profiler is on for the answer. Redirects are not followed.
     */
    protected static function sendField(KernelBrowser $client, string $path, string $field, string $value, bool $profile = false): Crawler
    {
        $page = $client->request('GET', $path);
        self::assertResponseStatusCodeSame(200);
        $input = $page->filter(sprintf('[name="%1$s"], [name$="[%1$s]"]', $field));
        $name = $input->attr('name');
        self::assertNotNull($name, sprintf('%s has no field "%s".', $path, $field));
        $form = $input->closest('form');
        self::assertNotNull($form, sprintf('%s has no form with the field "%s".', $path, $field));
        if ($profile) {
            $client->enableProfiler();
        }

        return $client->submit($form->form(), [$name => $value]);
    }

    /** A file as the browser uploads it, written under the data directory of the test. */
    protected static function upload(string $name, string $content): UploadedFile
    {
        $path = self::dataDir() . '/upload-' . bin2hex(random_bytes(6));
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, 'application/octet-stream', test: true);
    }

    /**
     * Opens /example and sends its note form with $text and, if given, $file as the upload "file";
     * $server are server parameters of the request. Redirects are not followed.
     *
     * @param array<string, string> $server
     */
    protected static function postNote(KernelBrowser $client, string $text, ?UploadedFile $file, array $server = []): Crawler
    {
        $page = $client->request('GET', '/example');
        self::assertResponseStatusCodeSame(200);
        $input = $page->filter('[name="text"], [name$="[text]"]');
        $name = $input->attr('name');
        self::assertNotNull($name, '/example has no field "text".');
        $form = $input->closest('form');
        self::assertNotNull($form, '/example has no form with the field "text".');
        $form = $form->form();
        $form[$name] = $text;

        return $client->request($form->getMethod(), $form->getUri(), $form->getPhpValues(), $file ? ['file' => $file] : [], $server);
    }

    /** The number of rows of core__file with the owner "example". */
    protected static function fileRows(): int
    {
        return (int) self::connection()->fetchOne("SELECT COUNT(*) FROM core__file WHERE owner = 'example'");
    }

    /**
     * The rules of GermanTexts::assertTextsAreGerman() for the domain "example" (call $client->enableProfiler()
     * before the request), with one exception: a text the module already translated from its German file
     * (the translation of a message collected as defined for "de" in the domain "example") and that the form looks up
     * a second time, so that it is missing, is not counted
     * as missing; that text must then stand on the page.
     */
    protected static function assertPageIsGerman(KernelBrowser $client): void
    {
        $profile = $client->getProfile();
        self::assertInstanceOf(Profile::class, $profile);
        $collector = $profile->getCollector('translation');
        self::assertInstanceOf(TranslationDataCollector::class, $collector);
        $messages = $collector->getMessages();
        $messages = $messages instanceof Data ? $messages->getValue(true) : $messages;
        self::assertIsArray($messages);
        self::assertContains('example', array_column($messages, 'domain'), 'The page shows no text of the module.');

        $german = [];
        foreach ($messages as $message) {
            if ($message['state'] === DataCollectorTranslator::MESSAGE_DEFINED && $message['locale'] === 'de' && $message['domain'] === 'example') {
                $german[] = $message['translation'];
            }
        }

        $wrong = [];
        $translated = [];
        foreach ($messages as $message) {
            if ($message['state'] === DataCollectorTranslator::MESSAGE_DEFINED && $message['locale'] === 'de') {
                continue;
            }
            if ($message['state'] === DataCollectorTranslator::MESSAGE_MISSING && in_array($message['id'], $german, true)) {
                $translated[] = (string) $message['id'];
                continue;
            }
            $wrong[] = $message['id'];
        }
        self::assertSame([], $wrong, 'Missing or fallback messages.');

        $text = $client->getCrawler()->text();
        foreach ($translated as $message) {
            self::assertStringContainsString($message, $text, 'The translated message does not stand on the page.');
        }
    }
}
