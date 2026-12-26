<?php

namespace Vereinshafen\Example;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Vereinshafen\Core\File\StoredFile;

#[ORM\Entity]
#[ORM\Table(name: 'example__note')]
#[ORM\Index(name: 'idx_example__note_file', columns: ['file_id'])]
final class Note
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(
        #[ORM\Column(length: 255)]
        private string $text,
        #[ORM\ManyToOne(targetEntity: StoredFile::class)]
        #[ORM\JoinColumn(name: 'file_id', nullable: true, onDelete: 'SET NULL')]
        private ?StoredFile $file = null,
    ) {
        $this->createdAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFile(): ?StoredFile
    {
        return $this->file;
    }

    public function getText(): string
    {
        return $this->text;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
