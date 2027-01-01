<?php

namespace Vereinshafen\Example;

use Symfony\Component\Translation\TranslatableMessage;
use Vereinshafen\Layout\Api\MenuProviderInterface;
use Vereinshafen\Layout\Model\MenuItem;

final class ExampleMenu implements MenuProviderInterface
{
    public function menuItems(): array
    {
        return [
            new MenuItem(new TranslatableMessage('menu.notes', domain: 'example'), 'example_notes', 'example.notes'),
        ];
    }
}
