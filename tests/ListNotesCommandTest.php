<?php

namespace Vereinshafen\Example\Tests;

use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Vereinshafen\Core\Tests\Support\ModuleTestCase;

// The module's tests are not autoloaded; the shared trait is loaded here.
require_once __DIR__ . '/ExampleFixture.php';

#[SkipDatabaseRollback]
final class ListNotesCommandTest extends ModuleTestCase
{
    use ExampleFixture;

    #[Test]
    public function MOD_07_NotesNewestFirstInGermanTime(): void
    {
        $client = self::startExample();
        self::storeNote('Boot kranen', new DateTimeImmutable('2026-01-15 11:05 UTC'));
        self::storeNote('Steg streichen', new DateTimeImmutable('2026-07-15 22:30 UTC'));

        $tester = new CommandTester((new Application($client->getKernel()))->find('vereinshafen:example:notes'));
        $tester->execute([]);

        $tester->assertCommandIsSuccessful();
        $lines = explode("\n", $tester->getDisplay());
        $summer = self::lineWith($lines, '16.07.2026 00:30');
        $winter = self::lineWith($lines, '15.01.2026 12:05');
        self::assertStringContainsString('Steg streichen', $lines[$summer]);
        self::assertStringContainsString('Boot kranen', $lines[$winter]);
        self::assertLessThan($winter, $summer, 'The newest note is not listed first.');
    }
}
