<?php

namespace Vereinshafen\Example;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Vereinshafen\Core\Settings\Settings;
use Vereinshafen\Core\Slot\SlotContributorInterface;

/** The notice in core.notice and the link to the public page in core.login. */
final readonly class ExampleSlots implements SlotContributorInterface
{
    public function __construct(
        private Settings $settings,
        private UrlGeneratorInterface $urls,
        private TranslatorInterface $translator,
    ) {
    }

    public function slots(): array
    {
        return ['core.notice', 'core.login'];
    }

    public function render(string $slot, array $context): string
    {
        if ($slot === 'core.notice') {
            $notice = $this->settings->get(NoticeSettings::KEY, '');
            if (!is_string($notice) || $notice === '') {
                return '';
            }

            return '<div class="alert alert-info" role="status">' . htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') . '</div>';
        }
        if ($slot === 'core.login') {
            return '<p class="text-center"><a href="' . htmlspecialchars($this->urls->generate('example_about'), ENT_QUOTES, 'UTF-8') . '">'
                . htmlspecialchars($this->translator->trans('login.about', [], 'example'), ENT_QUOTES, 'UTF-8') . '</a></p>';
        }

        return '';
    }
}
