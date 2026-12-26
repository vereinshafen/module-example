<?php

namespace Vereinshafen\Example\Tests;

use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\DomCrawler\Crawler;
use Vereinshafen\Core\Tests\Support\FinanceTestCase;
use Vereinshafen\Finance\Account\Account;

final class AccountKindTest extends FinanceTestCase
{
    private const string LIST = '/finance/accounts';
    private const string KIND = 'example';
    private const string NAME = 'Beispielkonto';
    private const string IDENTIFIER_LABEL = 'Kennung des Beispielkontos';
    private const string IDENTIFIER_HELP = 'Eine frei gewählte Kennung; das Beispielkonto nimmt jede an.';

    protected static function modules(): array
    {
        return ['finance', 'example'];
    }

    #[Test]
    public function KIND_01_FormOffersKind(): void
    {
        $page = $this->client->request('GET', self::LIST . '/new');
        self::assertResponseStatusCodeSame(200);

        $option = $page->filter(sprintf('select[name="kind"] option[value="%s"]', self::KIND));
        self::assertCount(1, $option, 'The form does not offer the kind of the module once.');
        self::assertSame(self::NAME, trim($option->text()));
        self::assertSame(self::IDENTIFIER_LABEL, $option->attr('data-identifier-label'));
        self::assertSame(self::IDENTIFIER_HELP, $option->attr('data-identifier-help'));

        // A refused save shows the identifier field of the submitted kind again.
        $page = $this->save(self::LIST . '/new', self::formValues(['name' => '']));
        self::assertRefusedAt('name', $page);
        self::assertStringContainsString(self::IDENTIFIER_LABEL, self::identifierRow($page)->filter('label')->text(), 'The identifier field does not carry the label of the kind.');
    }

    #[Test]
    public function KIND_01_AccountCreated(): void
    {
        $this->save(self::LIST . '/new', self::formValues());

        self::assertResponseRedirects(self::LIST);
        $account = self::stored(Account::class, ['name' => 'Beispiel Nord']);
        self::assertSame([self::KIND, 'BK-7/a'], [$account->getKind(), $account->getIdentifier()]);
    }

    #[Test]
    public function KIND_01_ListedWithKind(): void
    {
        self::storeAccount('Beispiel Nord', kind: self::KIND, identifier: 'BK-7/a');

        $page = $this->client->request('GET', self::LIST);
        self::assertResponseStatusCodeSame(200);
        self::assertStringContainsString(self::NAME, self::listRow('Beispiel Nord', $page)->text());
    }

    /**
     * The fields of a new account of the kind of the module, with these values replaced.
     *
     * @param array<string, string> $replaced
     *
     * @return array<string, string>
     */
    private static function formValues(array $replaced = []): array
    {
        return array_replace([
            'name' => 'Beispiel Nord',
            'kind' => self::KIND,
            'area' => (string) self::area()->getId(),
            'identifier' => 'BK-7/a',
            'opening_balance' => '12,50',
            'opening_date' => '01.01.2025',
        ], $replaced);
    }

    /** The form row of the identifier field. */
    private static function identifierRow(Crawler $page): Crawler
    {
        $input = $page->filter('[name="identifier"]');
        self::assertCount(1, $input, 'The form has no field "identifier".');
        $row = $input->closest('.mb-3');
        self::assertNotNull($row, 'The field "identifier" stands in no form row.');

        return $row;
    }
}
