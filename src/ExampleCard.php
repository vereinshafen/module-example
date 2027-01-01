<?php

namespace Vereinshafen\Example;

use Symfony\Component\Translation\TranslatableMessage;
use Vereinshafen\Example\Form\SettingsType;
use Vereinshafen\Settings\Api\SettingsCardInterface;
use Vereinshafen\Settings\Settings;

final readonly class ExampleCard implements SettingsCardInterface
{
    public function __construct(private Settings $settings)
    {
    }

    public function name(): string
    {
        return 'example';
    }

    public function title(): TranslatableMessage
    {
        return new TranslatableMessage('settings.title', domain: 'example');
    }

    public function formType(): string
    {
        return SettingsType::class;
    }

    public function load(): array
    {
        return ['recipient' => $this->settings->get('example.recipient')];
    }

    public function save(array|object $data): void
    {
        assert(is_array($data));
        $this->settings->set('example.recipient', $data['recipient']);
    }
}
