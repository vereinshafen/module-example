<?php

namespace Vereinshafen\Example;

use Symfony\Component\HttpFoundation\Request;
use Twig\Environment;
use Vereinshafen\Core\Settings\Settings;
use Vereinshafen\Core\Settings\SettingsContributorInterface;

/** The card "Beispielmodul" on /system/settings: the notice above every page. */
final class NoticeSettings implements SettingsContributorInterface
{
    /** The key of the card and the name of the setting; the value is a string, '' when there is no notice. */
    public const string KEY = 'example.notice';

    /** The name of the text field of the card. */
    public const string FIELD = 'example_notice';

    private const int MAX_LENGTH = 255;

    /** The refused text of this request, shown again by render(). */
    private ?string $refused = null;

    public function __construct(
        private readonly Settings $settings,
        private readonly Environment $twig,
    ) {
    }

    public function key(): string
    {
        return self::KEY;
    }

    public function right(): string
    {
        return ExampleModule::CONFIGURE;
    }

    public function render(): string
    {
        $saved = $this->settings->get(self::KEY, '');

        return $this->twig->render('@Example/_notice_settings.html.twig', [
            'notice' => $this->refused ?? (is_string($saved) ? $saved : ''),
            'invalid' => $this->refused !== null,
        ]);
    }

    public function handle(Request $request): bool
    {
        $text = trim((string) $request->request->get(self::FIELD, ''));
        if (mb_strlen($text) > self::MAX_LENGTH) {
            $this->refused = $text;

            return false;
        }
        $this->settings->set(self::KEY, $text);

        return true;
    }
}
