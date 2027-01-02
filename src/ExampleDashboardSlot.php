<?php

namespace Vereinshafen\Example;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Twig\Environment;
use Vereinshafen\Access\UserAreas;
use Vereinshafen\Example\Entity\Note;
use Vereinshafen\Layout\Api\PageSlotInterface;

final readonly class ExampleDashboardSlot implements PageSlotInterface
{
    public function __construct(
        private Environment $twig,
        private EntityManagerInterface $entityManager,
        private AuthorizationCheckerInterface $authorizationChecker,
        private UserAreas $userAreas
    ) {
    }

    public function slot(): string
    {
        return 'dashboard';
    }

    public function html(): string
    {
        if (!$this->authorizationChecker->isGranted('example.notes')) {
            return '';
        }

        $notes = $this->entityManager->getRepository(Note::class)->findBy(
            ['area' => $this->userAreas->all('example.notes')],
            ['createdAt' => 'DESC'],
            3
        );

        return $this->twig->render('@ExampleModule/dashboard.html.twig', ['notes' => $notes]);
    }
}
