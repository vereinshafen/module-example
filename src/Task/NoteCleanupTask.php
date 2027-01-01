<?php

namespace Vereinshafen\Example\Task;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;
use Vereinshafen\Cron\Api\ScheduledTaskInterface;
use Vereinshafen\Example\Entity\Note;

/** Deletes notes older than a year, every night at three. */
final readonly class NoteCleanupTask implements ScheduledTaskInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ClockInterface $clock
    ) {
    }

    public function cronExpression(): string
    {
        return '0 3 * * *';
    }

    public function run(): void
    {
        $this->entityManager->createQueryBuilder()
            ->delete(Note::class, 'note')
            ->where('note.createdAt < :limit')
            ->setParameter('limit', $this->clock->now()->modify('-1 year'))
            ->getQuery()
            ->execute();
    }
}
