<?php

namespace Vereinshafen\Example\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Vereinshafen\Area\Api\BelongsToAreaInterface;
use Vereinshafen\Area\Entity\Area;

#[ORM\Entity]
#[ORM\Table(name: 'example_note')]
class Note implements BelongsToAreaInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private Area $area,
        #[ORM\Column(type: Types::TEXT)]
        private string $text,
        #[ORM\Column]
        private DateTimeImmutable $createdAt
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getArea(): Area
    {
        return $this->area;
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
