<?php

namespace Vereinshafen\Example;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;
use Vereinshafen\Core\Dashboard\DashboardWidgetInterface;
use Vereinshafen\Core\Dashboard\DashboardWidgetSize;

/** The card "Beispielnotizen" on the dashboard: the number of notes and a link, only with the right example.use. */
final class DashboardCard implements DashboardWidgetInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AuthorizationCheckerInterface $authorization,
        private readonly Environment $twig,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function key(): string
    {
        return 'example.notes';
    }

    public function label(): string
    {
        return $this->translator->trans('widget.label', [], 'example');
    }

    public function size(): DashboardWidgetSize
    {
        return DashboardWidgetSize::Card;
    }

    public function inDefaultSet(): bool
    {
        return true;
    }

    public function defaultOrder(): int
    {
        return 0;
    }

    public function render(): string
    {
        if (!$this->authorization->isGranted(ExampleModule::USE)) {
            return '';
        }
        $count = (int) $this->entityManager->createQuery(sprintf('SELECT COUNT(n.id) FROM %s n', Note::class))->getSingleScalarResult();

        return $this->twig->render('@Example/_dashboard_card.html.twig', ['count' => $count]);
    }
}
