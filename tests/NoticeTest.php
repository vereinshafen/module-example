<?php

namespace Vereinshafen\Example\Tests;

use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Environment;
use Vereinshafen\Core\Settings\Settings;
use Vereinshafen\Core\Slot\SlotTwigExtension;
use Vereinshafen\Core\Tests\Support\AccessFixture;
use Vereinshafen\Core\Tests\Support\ModuleTestCase;
use Vereinshafen\Core\Tests\Support\TestPrincipal;
use Vereinshafen\Example\ExampleModule;
use Vereinshafen\Example\NoticeSettings;

// The module's tests are not autoloaded; the shared trait is loaded here.
require_once __DIR__ . '/ExampleFixture.php';

#[SkipDatabaseRollback]
final class NoticeTest extends ModuleTestCase
{
    use ExampleFixture;

    private const string MESSAGE = 'Der Hinweis darf höchstens 255 Zeichen lang sein.';

    private const string MARKUP = '<b>Hafen</b> gesperrt';

    #[Test]
    public function SET_01_SaveNotice(): void
    {
        $client = self::startExample();
        $configurer = self::configurer($client);

        self::asUser($client, $configurer, static function () use ($client): void {
            $page = $client->request('GET', '/system/settings');
            self::assertResponseStatusCodeSame(200);
            self::assertStringContainsString('Beispielmodul', self::card($page)->text(), 'The card has no heading "Beispielmodul".');
            self::submitNotice($client, $page, 'Hafen gesperrt');
        });

        self::assertResponseRedirects('/system/settings');
        self::assertSame('Hafen gesperrt', self::settings()->get(NoticeSettings::KEY));
        self::assertSame('Hafen gesperrt', self::fieldValue($client, $configurer));
    }

    #[Test]
    public function SET_01_ClearNotice(): void
    {
        $client = self::startExample();
        $configurer = self::configurer($client);
        self::settings()->set(NoticeSettings::KEY, 'Hafen gesperrt');

        self::asUser($client, $configurer, static function () use ($client): void {
            self::submitNotice($client, $client->request('GET', '/system/settings'), '');
        });

        self::assertResponseRedirects('/system/settings');
        self::assertSame('', self::settings()->get(NoticeSettings::KEY));
        self::assertSame('', self::fieldValue($client, $configurer));
    }

    #[Test]
    public function SET_02_NoCardWithoutRight(): void
    {
        $client = self::startExample();
        $without = self::user($client, 'member:2', true);

        $page = null;
        self::asUser($client, $without, static function () use ($client, &$page): void {
            $page = $client->request('GET', '/system/settings');
        });

        self::assertInstanceOf(Crawler::class, $page);
        $status = $client->getResponse()->getStatusCode();
        if ($status === 403) {
            return;
        }
        self::assertSame(200, $status, 'The settings page is neither refused nor shown.');
        self::assertCount(0, $page->filter(sprintf('[name="%s"]', NoticeSettings::FIELD)), 'The page has the field of the card.');
        self::assertCount(0, $page->filter('form')->reduce(static fn(Crawler $form): bool => str_contains($form->text(), 'Beispielmodul')), 'The page has the card "Beispielmodul".');
    }

    #[Test]
    public function SET_02_SaveRefused(): void
    {
        $client = self::startExample();
        $without = self::user($client, 'member:2', true);
        self::settings()->set(NoticeSettings::KEY, 'Hafen gesperrt');

        self::asUser($client, $without, static function () use ($client): void {
            $client->request('POST', '/system/settings', ['_card' => NoticeSettings::KEY, NoticeSettings::FIELD => 'Steg gesperrt']);
        });

        self::assertResponseStatusCodeSame(403);
        self::assertSame('Hafen gesperrt', self::settings()->get(NoticeSettings::KEY));
    }

    #[Test]
    public function SET_03_LongNoticeRefused(): void
    {
        $client = self::startExample();
        $configurer = self::configurer($client);
        self::settings()->set(NoticeSettings::KEY, 'Hafen gesperrt');
        $long = str_repeat('a', 256);

        $page = null;
        self::asUser($client, $configurer, static function () use ($client, $long, &$page): void {
            $page = self::submitNotice($client, $client->request('GET', '/system/settings'), $long);
        });

        self::assertResponseStatusCodeSame(200);
        self::assertInstanceOf(Crawler::class, $page);
        $input = self::card($page)->filter(sprintf('[name="%s"]', NoticeSettings::FIELD));
        self::assertSame($long, self::valueOf($input), 'The entered text does not stay in the field.');
        self::assertStringContainsString('is-invalid', (string) $input->attr('class'), 'The field is not marked as invalid.');
        $feedback = self::card($page)->filter('.invalid-feedback');
        self::assertCount(1, $feedback, 'No message stands at the field.');
        self::assertSame(self::MESSAGE, trim($feedback->text()));
        self::assertSame('Hafen gesperrt', self::settings()->get(NoticeSettings::KEY));

        $allowed = str_repeat('b', 255);
        self::asUser($client, $configurer, static function () use ($client, $allowed): void {
            self::submitNotice($client, $client->request('GET', '/system/settings'), $allowed);
        });

        self::assertResponseRedirects('/system/settings');
        self::assertSame($allowed, self::settings()->get(NoticeSettings::KEY));
    }

    /** @return iterable<string, array{string, bool}> path, logged in as the administrator */
    public static function noticePages(): iterable
    {
        yield 'dashboard for the administrator' => ['/', true];
        yield 'public page for a visitor' => ['/example/about', false];
        yield 'login page for a visitor' => ['/login', false];
    }

    #[Test]
    #[DataProvider('noticePages')]
    public function SLOT_01_NoticeOnPages(string $path, bool $administrator): void
    {
        $client = self::startExample();
        self::settings()->set(NoticeSettings::KEY, self::MARKUP);
        if (!$administrator) {
            $client->restart();
        }

        $page = $client->request('GET', $path);

        self::assertResponseStatusCodeSame(200);
        self::assertStringContainsString(self::MARKUP, $page->text(), 'The notice does not stand on the page as plain text.');
        self::assertCount(0, $page->filter('b')->reduce(static fn(Crawler $b): bool => str_contains($b->text(), 'Hafen')), 'The notice is shown as HTML.');
    }

    #[Test]
    public function SLOT_01_NothingWithoutNotice(): void
    {
        $client = self::startExample();
        self::settings()->set(NoticeSettings::KEY, 'Hafen gesperrt');
        self::assertStringContainsString('Hafen gesperrt', $client->request('GET', '/')->text(), 'The saved notice does not appear.');

        self::settings()->set(NoticeSettings::KEY, '');

        self::assertStringNotContainsString('Hafen gesperrt', $client->request('GET', '/')->text());
        $client->restart();
        self::assertStringNotContainsString('Hafen gesperrt', $client->request('GET', '/login')->text());
        self::assertSame('', self::slot('core.notice'));
    }

    #[Test]
    public function SLOT_02_LinkOnLoginPage(): void
    {
        $client = self::startExample();
        $client->restart();

        $page = $client->request('GET', '/login');

        self::assertResponseStatusCodeSame(200);
        $link = $page->filter('a[href="/example/about"]');
        self::assertCount(1, $link, 'The login page has not exactly one link to /example/about.');
        self::assertSame('Über das Beispielmodul', trim($link->text()));
        $after = $page->filterXPath('//form[.//input[@name="_password"]]/following::a[@href="/example/about"]');
        self::assertCount(1, $after, 'The link does not stand after the login form.');
    }

    /** member:1, granted for all areas a role holding only ExampleModule::CONFIGURE. */
    private static function configurer(KernelBrowser $client): TestPrincipal
    {
        $container = $client->getContainer();
        $role = AccessFixture::role($container, 'Beispiel einstellen', [ExampleModule::CONFIGURE]);
        AccessFixture::grant($container, $role, 'member:1', null);

        return new TestPrincipal('member:1');
    }

    /** The form of the card "Beispielmodul" on the settings page: the one around the field of the notice. */
    private static function card(Crawler $page): Crawler
    {
        $input = $page->filter(sprintf('[name="%s"]', NoticeSettings::FIELD));
        self::assertCount(1, $input, 'The settings page has no field of the notice.');
        $form = $input->closest('form');
        self::assertNotNull($form, 'The field of the notice stands in no form.');

        return $form;
    }

    /** Submits the card's form as the page renders it, with $text in the field; redirects are not followed. */
    private static function submitNotice(KernelBrowser $client, Crawler $page, string $text): Crawler
    {
        return $client->submit(self::card($page)->form(), [NoticeSettings::FIELD => $text]);
    }

    /** The value of the field of the notice on the settings page as $user sees it. */
    private static function fieldValue(KernelBrowser $client, TestPrincipal $user): string
    {
        $page = null;
        self::asUser($client, $user, static function () use ($client, &$page): void {
            $page = $client->request('GET', '/system/settings');
        });
        self::assertResponseStatusCodeSame(200);
        self::assertInstanceOf(Crawler::class, $page);

        return self::valueOf(self::card($page)->filter(sprintf('[name="%s"]', NoticeSettings::FIELD)));
    }

    /** The value of an input or the content of a textarea. */
    private static function valueOf(Crawler $input): string
    {
        self::assertCount(1, $input);

        return $input->nodeName() === 'textarea' ? $input->text('', false) : (string) $input->attr('value');
    }

    private static function settings(): Settings
    {
        $settings = self::getContainer()->get(Settings::class);
        self::assertInstanceOf(Settings::class, $settings);

        return $settings;
    }

    /** What the product puts into the slot, as the Twig function slot() collects it. */
    private static function slot(string $name): string
    {
        $twig = self::getContainer()->get(Environment::class);
        self::assertInstanceOf(Environment::class, $twig);

        return $twig->getExtension(SlotTwigExtension::class)->slot($name);
    }
}
