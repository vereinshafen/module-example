<?php

namespace Vereinshafen\Example;

use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatableInterface;
use Vereinshafen\Access\Api\RightProviderInterface;
use Vereinshafen\Access\Model\Right;

final class ExampleRights implements RightProviderInterface
{
    public function rights(): array
    {
        return [new Right('example.notes', new TranslatableMessage('note.right', domain: 'example'), perArea: true)];
    }

    public function heading(): TranslatableInterface
    {
        return new TranslatableMessage('module.name', domain: 'example');
    }
}
