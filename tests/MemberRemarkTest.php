<?php

namespace Vereinshafen\Example\Tests;

use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\DomCrawler\Field\FormField;
use Twig\Environment;
use Vereinshafen\Core\Background\CronRunner;
use Vereinshafen\Core\Slot\SlotTwigExtension;
use Vereinshafen\Core\Tests\Support\GermanTexts;
use Vereinshafen\Core\Tests\Support\MembersTestCase;
use Vereinshafen\Members\Member\Member;
use Vereinshafen\Members\Member\MemberDirectory;
use Vereinshafen\Members\Member\MemberService;

final class MemberRemarkTest extends MembersTestCase
{
    use GermanTexts;

    protected static function modules(): array
    {
        return ['members', 'example'];
    }

    #[Test]
    public function MOD_06_FieldInTheMemberForm(): void
    {
        $field = $this->remarkField('/members/new');
        self::assertSame('Bemerkung', trim($field->getLabel()->textContent ?? ''));
        self::assertSame('', $field->getValue());

        self::assertRefusedAt('last_name', $this->save('/members/new', ['first_name' => 'Svea', 'last_name' => '', 'example_remark' => 'Hat den Schlüssel']));
        self::assertSame([], self::remarks());

        $this->save('/members/new', ['first_name' => 'Svea', 'last_name' => 'Ankerberg', 'example_remark' => 'Hat den Schlüssel']);
        $id = (int) self::stored(Member::class, [])->getId();
        self::assertResponseRedirects(sprintf('/members/%d', $id));
        self::assertSame([$id => 'Hat den Schlüssel'], self::remarks());

        $path = sprintf('/members/%d/edit', $id);
        self::assertSame('Hat den Schlüssel', $this->remarkField($path)->getValue());

        self::assertRefusedAt('last_name', $this->save($path, ['last_name' => '', 'example_remark' => 'Hilft beim Fest']));
        self::assertSame([$id => 'Hat den Schlüssel'], self::remarks());

        $this->save($path, ['example_remark' => 'Hilft beim Fest']);
        self::assertResponseRedirects(sprintf('/members/%d', $id));
        self::assertSame([$id => 'Hilft beim Fest'], self::remarks());

        $this->save($path, ['example_remark' => '']);
        self::assertResponseRedirects(sprintf('/members/%d', $id));
        // Whether a cleared remark keeps an empty row is left open.
        self::assertSame([], array_filter(self::remarks(), static fn(string $text): bool => $text !== ''));
        self::assertSame('', $this->remarkField($path)->getValue());
    }

    #[Test]
    public function MEM_07_RemarkGoesWithTheMember(): void
    {
        $svea = self::storeMemberWithRemark('Svea', 'Hat den Schlüssel');
        $piet = self::storeMemberWithRemark('Piet', 'Hilft beim Fest');
        $jonte = self::storeMemberWithRemark('Jonte', 'Streicht den Steg');

        self::deleteMember($svea);
        self::assertSame([$piet => 'Hilft beim Fest', $jonte => 'Streicht den Steg'], self::remarks());

        self::install(on: ['members'], off: ['example']);
        self::deleteMember($piet);
        self::assertSame([$piet => 'Hilft beim Fest', $jonte => 'Streicht den Steg'], self::remarks());

        // One background run: the due task queues the message, which is handled in the same run.
        self::install(on: self::modules());
        self::assertTrue(self::service(CronRunner::class)->run(), 'Another run holds the lock.');
        self::assertSame([$jonte => 'Streicht den Steg'], self::remarks());
    }

    #[Test]
    public function REM_06_LongRemarkRefused(): void
    {
        $id = self::storeMemberWithRemark('Svea', 'Hat den Schlüssel');
        $path = sprintf('/members/%d/edit', $id);

        self::assertRefusedAt('example_remark', $this->save($path, ['example_remark' => str_repeat('a', 256)]));
        self::assertSame([$id => 'Hat den Schlüssel'], self::remarks());

        $this->save($path, ['example_remark' => str_repeat('b', 255)]);
        self::assertResponseRedirects(sprintf('/members/%d', $id));
        self::assertSame([$id => str_repeat('b', 255)], self::remarks());
    }

    #[Test]
    public function UI_02_MemberFormIsGerman(): void
    {
        $id = self::storeMemberWithRemark('Svea', 'Hat den Schlüssel');
        $path = sprintf('/members/%d/edit', $id);

        $this->client->enableProfiler();
        $this->remarkField($path);
        self::assertResponseStatusCodeSame(200);
        self::assertTextsAreGerman($this->client, 'example');

        $form = $this->client->request('GET', $path)->selectButton('Speichern')->form();
        $this->client->enableProfiler();
        $this->client->submit($form, ['example_remark' => str_repeat('a', 256)]);
        self::assertResponseStatusCodeSame(422);
        self::assertTextsAreGerman($this->client, 'example');
    }

    #[Test]
    public function SLOT_03_RemarkSection(): void
    {
        $id = self::storeMemberWithRemark('Svea', '<i>Hat den Schlüssel</i>');

        $page = $this->client->request('GET', sprintf('/members/%d', $id));

        self::assertResponseStatusCodeSame(200);
        $section = self::remarkSections($page);
        self::assertCount(1, $section, 'The page of the member has not exactly one section "Bemerkung".');
        self::assertStringContainsString('<i>Hat den Schlüssel</i>', $section->text(), 'The remark does not stand in the section as plain text.');
        self::assertCount(0, $section->filter('i'), 'The remark is shown as HTML.');
    }

    #[Test]
    public function SLOT_03_NoSectionWithoutRemark(): void
    {
        $id = (int) self::storeMember(self::input('Piet', 'Ankerberg'))->getId();

        $page = $this->client->request('GET', sprintf('/members/%d', $id));

        self::assertResponseStatusCodeSame(200);
        self::assertCount(0, self::remarkSections($page));
        $twig = self::service(Environment::class);
        $member = self::service(MemberDirectory::class)->get($id);
        self::assertSame('', $twig->getExtension(SlotTwigExtension::class)->slot('members.member.detail', ['member' => $member]));
    }

    #[Test]
    public function UI_04_RemarkSectionIsGerman(): void
    {
        $id = self::storeMemberWithRemark('Svea', 'Hat den Schlüssel');

        $this->client->enableProfiler();
        $page = $this->client->request('GET', sprintf('/members/%d', $id));

        self::assertResponseStatusCodeSame(200);
        self::assertCount(1, self::remarkSections($page), 'The page of the member has not exactly one section "Bemerkung".');
        self::assertTextsAreGerman($this->client, 'example');
    }

    private function remarkField(string $path): FormField
    {
        $form = $this->client->request('GET', $path)->selectButton('Speichern')->form();
        self::assertTrue($form->has('example_remark'), 'The member form has no field "example_remark".');
        $field = $form->get('example_remark');
        self::assertInstanceOf(FormField::class, $field);

        return $field;
    }

    private static function storeMemberWithRemark(string $firstName, string $remark): int
    {
        $id = (int) self::storeMember(self::input($firstName, 'Ankerberg'))->getId();
        self::connection()->insert('example__remark', ['member_id' => $id, 'text' => $remark]);

        return $id;
    }

    private static function deleteMember(int $id): void
    {
        self::service(MemberService::class)->delete(self::stored(Member::class, ['id' => $id]));
    }

    /** The cards of the page titled "Bemerkung". */
    private static function remarkSections(Crawler $page): Crawler
    {
        return $page->filter('.card')->reduce(static fn(Crawler $card): bool => $card->filter('.card-title')->count() > 0 && trim($card->filter('.card-title')->first()->text()) === 'Bemerkung');
    }

    /** @return array<int, string> every remark in the database, by member id */
    private static function remarks(): array
    {
        $remarks = [];
        foreach (self::connection()->fetchAllNumeric('SELECT member_id, text FROM example__remark ORDER BY member_id') as [$member, $text]) {
            $remarks[(int) $member] = (string) $text;
        }

        return $remarks;
    }
}
