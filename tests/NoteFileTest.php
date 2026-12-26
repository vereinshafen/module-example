<?php

namespace Vereinshafen\Example\Tests;

use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use FilesystemIterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Vereinshafen\Core\Tests\Support\ModuleTestCase;

// The module's tests are not autoloaded; the shared trait is loaded here.
require_once __DIR__ . '/ExampleFixture.php';

#[SkipDatabaseRollback]
final class NoteFileTest extends ModuleTestCase
{
    use ExampleFixture;

    private const string TOO_LARGE = 'Die Datei darf höchstens 1 MB groß sein.';

    #[Test]
    public function FILE_01_UploadAndDownload(): void
    {
        $client = self::startExample();
        $content = "\x00\xff" . random_bytes(2000);

        self::postNote($client, 'Protokoll', self::upload('Protokoll März.pdf', $content));
        self::assertResponseRedirects('/example', 303);
        $row = self::rowOf($client->request('GET', '/example'), 'Protokoll');

        $link = $row->filter('a[href^="/example/file/"]');
        self::assertCount(1, $link, 'The note has no link to its file.');
        self::assertSame('Protokoll März.pdf', trim($link->text()));

        $client->click($link->link());
        self::assertResponseStatusCodeSame(200);
        self::assertStringStartsWith('attachment', (string) $client->getResponse()->headers->get('Content-Disposition'));
        self::assertSame($content, $client->getInternalResponse()->getContent());
    }

    #[Test]
    public function FILE_01_NoteWithoutFile(): void
    {
        $client = self::startExample();
        $files = self::fileRows();

        self::postNote($client, 'Steg streichen', null);
        self::assertResponseRedirects('/example', 303);
        $row = self::rowOf($client->request('GET', '/example'), 'Steg streichen');

        self::assertCount(0, $row->filter('a[href^="/example/file/"]'));
        self::assertSame($files, self::fileRows());
    }

    #[Test]
    public function FILE_01_MissingFileNotFound(): void
    {
        $client = self::startExample();
        $href = self::noteWithFile($client, 'Protokoll', 'Protokoll.pdf', 'Inhalt des Protokolls');
        $stored = self::connection()->fetchFirstColumn("SELECT stored_name FROM core__file WHERE owner = 'example'");
        self::assertCount(1, $stored);
        $path = sprintf('%s/files/example/%s', self::dataDir(), (string) $stored[0]);
        self::assertFileExists($path);
        unlink($path);

        $client->request('GET', $href);
        self::assertResponseStatusCodeSame(404);

        $unknown = (int) self::connection()->fetchOne('SELECT COALESCE(MAX(id), 0) FROM example__note') + 1000;
        $client->request('GET', '/example/file/' . $unknown);
        self::assertResponseStatusCodeSame(404);
    }

    #[Test]
    public function FILE_02_DownloadNeedsTheRight(): void
    {
        $client = self::startExample();
        $with = self::user($client, 'member:1', true);
        $without = self::user($client, 'member:2', false);
        $content = "\x00\xff" . random_bytes(2000);
        $href = self::noteWithFile($client, 'Protokoll', 'Protokoll.pdf', $content);

        self::asUser($client, $with, static fn() => $client->request('GET', $href));
        self::assertResponseStatusCodeSame(200);
        self::assertSame($content, $client->getInternalResponse()->getContent());

        self::asUser($client, $without, static fn() => $client->request('GET', $href));
        self::assertResponseStatusCodeSame(403);
        self::assertStringNotContainsString($content, $client->getInternalResponse()->getContent());
    }

    /** @return iterable<string, array{int<1, max>|null, int, array<string, string>, bool}> size of the file (null: an upload error), upload error, server parameters, refused */
    public static function largeFiles(): iterable
    {
        yield '1,048,577 bytes' => [1_048_577, UPLOAD_ERR_OK, [], true];
        yield 'UPLOAD_ERR_INI_SIZE' => [null, UPLOAD_ERR_INI_SIZE, [], true];
        yield 'over the server limit' => [100, UPLOAD_ERR_OK, ['CONTENT_LENGTH' => '99999999999'], true];
        yield '1,048,576 bytes' => [1_048_576, UPLOAD_ERR_OK, [], false];
    }

    /**
     * @param int<1, max>|null      $size
     * @param array<string, string> $server
     */
    #[Test]
    #[DataProvider('largeFiles')]
    public function FILE_03_LargeFileRefused(?int $size, int $error, array $server, bool $refused): void
    {
        $client = self::startExample();
        $file = $size === null
            ? new UploadedFile('', 'riesig.bin', 'application/octet-stream', $error, true)
            : self::upload('riesig.bin', random_bytes($size));
        $notes = self::noteCount();
        $rows = self::fileRows();
        $onDisk = self::filesOnDisk();

        $page = self::postNote($client, 'Protokoll', $file, $server);

        if ($refused) {
            self::assertResponseStatusCodeSame(422);
            self::assertStringContainsString(self::TOO_LARGE, $page->text());
            self::assertSame($notes, self::noteCount());
            self::assertSame($rows, self::fileRows());
            self::assertSame($onDisk, self::filesOnDisk());
        } else {
            self::assertResponseRedirects('/example', 303);
            self::assertSame($notes + 1, self::noteCount());
            self::assertSame($rows + 1, self::fileRows());
        }
    }

    /** Saves a note with a file through the form; returns the href of its file link in the list. */
    private static function noteWithFile(KernelBrowser $client, string $text, string $name, string $content): string
    {
        self::postNote($client, $text, self::upload($name, $content));
        self::assertResponseRedirects('/example', 303);
        $href = self::rowOf($client->request('GET', '/example'), $text)->filter('a[href^="/example/file/"]')->attr('href');
        self::assertNotNull($href, 'The note has no link to its file.');

        return $href;
    }

    /** The one list row that shows $text. */
    private static function rowOf(Crawler $page, string $text): Crawler
    {
        self::assertResponseStatusCodeSame(200);
        $row = $page->filter('[data-list-row]')->reduce(static fn(Crawler $row): bool => str_contains($row->text(), $text));
        self::assertCount(1, $row, sprintf('Not exactly one list row shows "%s".', $text));

        return $row;
    }

    private static function noteCount(): int
    {
        return (int) self::connection()->fetchOne('SELECT COUNT(*) FROM example__note');
    }

    /** The number of files under files/example/ of the data directory. */
    private static function filesOnDisk(): int
    {
        $directory = self::dataDir() . '/files/example';
        if (!is_dir($directory)) {
            return 0;
        }

        return iterator_count(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)));
    }
}
