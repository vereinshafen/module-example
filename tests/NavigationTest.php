<?php

namespace Vereinshafen\Example\Tests;

use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;
use Vereinshafen\Core\Tests\Support\AdminFixture;
use Vereinshafen\Core\Tests\Support\ModuleTestCase;
use Vereinshafen\Core\Tests\Support\TestPrincipal;

// The module's tests are not autoloaded; the shared trait is loaded here.
require_once __DIR__ . '/ExampleFixture.php';

#[SkipDatabaseRollback]
final class NavigationTest extends ModuleTestCase
{
    use ExampleFixture;

    #[Test]
    public function MOD_04_PublicPageWithoutLogin(): void
    {
        $client = self::startExample();
        self::storeNote('Steg streichen', new DateTimeImmutable('2026-03-05 18:30 UTC'));

        // A visitor without login: no session cookie.
        $client->restart();
        $page = $client->request('GET', '/example/about');

        self::assertResponseStatusCodeSame(200);
        self::assertCount(0, $page->filter('input[type="password"]'), 'The page is the login.');
        $html = (string) $client->getResponse()->getContent();
        self::assertStringNotContainsString('Steg streichen', $html);
        self::assertStringNotContainsString(AdminFixture::EMAIL, $html);
    }

    #[Test]
    public function MOD_05_MenuForUsersWithTheRight(): void
    {
        $client = self::startExample();
        $with = self::user($client, 'member:1', true);
        $without = self::user($client, 'member:2', false);

        self::assertSame('Beispielnotizen', self::linkText(self::page($client, $with, '/')->filter('#sidebar-menu'), '/example'));
        // The layout shows the sub entries of an entry only while it is open, on its own pages.
        self::assertSame('Notizen per Mail', self::linkText(self::page($client, $with, '/example')->filter('#sidebar-menu'), '/example/mail'));

        $menu = self::dashboard($client, $without)->filter('#sidebar-menu');
        self::assertCount(0, $menu->filter('a[href="/example"]'));
        self::assertCount(0, $menu->filter('a[href="/example/mail"]'));
    }

    #[Test]
    public function MOD_06_CardShowsTheNumberAndALink(): void
    {
        $client = self::startExample();
        self::storeNote('Boot kranen', new DateTimeImmutable('2026-01-20 09:00 UTC'));
        self::storeNote('Steg streichen', new DateTimeImmutable('2026-03-05 18:30 UTC'));
        $with = self::user($client, 'member:1', true);

        $card = self::dashboard($client, $with)->filter('[data-widget="example.notes"]');

        self::assertCount(1, $card, 'The dashboard has no card of the notes.');
        self::assertStringContainsString('2 Notizen.', $card->text());
        self::assertGreaterThan(0, $card->filter('a[href="/example"]')->count(), 'The card has no link to the notes.');
    }

    #[Test]
    public function MOD_06_NoCardWithoutTheRight(): void
    {
        $client = self::startExample();
        self::storeNote('Steg streichen', new DateTimeImmutable('2026-03-05 18:30 UTC'));
        $without = self::user($client, 'member:2', false);

        self::assertCount(0, self::dashboard($client, $without)->filter('[data-widget="example.notes"]'));
    }

    #[Test]
    public function SRC_01_LogoFromHomepage(): void
    {
        $client = self::startExample();

        // A visitor without login: no session cookie.
        $client->restart();
        $page = $client->request('GET', '/example/about');

        self::assertResponseStatusCodeSame(200);
        $logo = $page->filter('img[src="https://vereinshafen.github.io/logo.svg"]');
        self::assertCount(1, $logo, 'The page shows no logo from the homepage.');
        self::assertSame('Logo von Vereinshafen', $logo->attr('alt'));
        self::assertContains('https://vereinshafen.github.io', self::policy($client)['img-src'] ?? []);
    }

    private static function dashboard(KernelBrowser $client, TestPrincipal $user): Crawler
    {
        return self::page($client, $user, '/');
    }

    private static function page(KernelBrowser $client, TestPrincipal $user, string $path): Crawler
    {
        $page = null;
        self::asUser($client, $user, static function () use ($client, $path, &$page): void {
            $page = $client->request('GET', $path);
        });
        self::assertResponseStatusCodeSame(200, sprintf('%s does not open.', $path));
        self::assertInstanceOf(Crawler::class, $page);

        return $page;
    }

    /** @return array<string, list<string>> the sources of each directive of the Content-Security-Policy, by the lower-cased directive name */
    private static function policy(KernelBrowser $client): array
    {
        $policy = [];
        foreach (explode(';', (string) $client->getResponse()->headers->get('Content-Security-Policy')) as $directive) {
            $parts = preg_split('/\s+/', trim($directive), -1, PREG_SPLIT_NO_EMPTY);
            if ($parts === false || $parts === []) {
                continue;
            }
            $policy[strtolower(array_shift($parts))] = $parts;
        }

        return $policy;
    }

    /** The text of the one link of the menu to the path. */
    private static function linkText(Crawler $menu, string $path): string
    {
        $link = $menu->filter(sprintf('a[href="%s"]', $path));
        self::assertCount(1, $link, sprintf('The menu has not exactly one link to %s.', $path));

        return trim($link->text());
    }
}
