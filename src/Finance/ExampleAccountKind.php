<?php

namespace Vereinshafen\Example\Finance;

use Vereinshafen\Finance\Account\AccountKindInterface;

/**
 * An account kind of the module that takes every identifier and imports files.
 */
final class ExampleAccountKind implements AccountKindInterface
{
    public const string KEY = 'example';

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'kind.label';
    }

    public function identifierLabel(): string
    {
        return 'kind.identifier';
    }

    public function identifierHelp(): string
    {
        return 'kind.identifier_help';
    }

    public function translationDomain(): string
    {
        return 'example';
    }

    public function checkIdentifier(string $identifier): ?string
    {
        return null;
    }

    public function importsFiles(): bool
    {
        return true;
    }
}
