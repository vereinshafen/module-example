<?php

namespace Vereinshafen\Example\Command;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Vereinshafen\Example\Entity\Note;

#[AsCommand('example:notes', 'Lists all notes')]
final readonly class ListNotesCommand
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        foreach ($this->entityManager->getRepository(Note::class)->findAll() as $note) {
            $io->writeln($note->getText());
        }

        return Command::SUCCESS;
    }
}
