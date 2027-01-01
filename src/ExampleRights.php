<?php

namespace Vereinshafen\Example;

use Symfony\Component\Translation\TranslatableMessage;
use Vereinshafen\User\Api\RightProviderInterface;
use Vereinshafen\User\Model\Right;

final class ExampleRights implements RightProviderInterface
{
    public function rights(): array
    {
        return [new Right('example.notes', new TranslatableMessage('right.notes', domain: 'example'))];
    }
}
