<?php

namespace Vereinshafen\Example;

use Doctrine\ORM\EntityManagerInterface;
use Twig\Environment;
use Vereinshafen\Example\Entity\Note;
use Vereinshafen\Layout\Api\PageSlotInterface;

final readonly class ExampleDashboardSlot implements PageSlotInterface
{
    public function __construct(
        private Environment $twig,
        private EntityManagerInterface $entityManager
    ) {
    }

    public function slot(): string
    {
        return 'dashboard';
    }

    public function html(): string
    {
        $count = $this->entityManager->getRepository(Note::class)->count();

        return $this->twig->render('@ExampleModule/dashboard.html.twig', ['count' => $count]);
    }
}
