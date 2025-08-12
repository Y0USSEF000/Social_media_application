<?php

namespace App\Entity;

use App\Repository\RoomRepository;
use Doctrine\ORM\Mapping as ORM;
use DateTimeImmutable;

#[ORM\Entity(repositoryClass: RoomRepository::class)]
#[ORM\Table(name: 'room')]
class ServerRoom
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    // Relation many-to-one vers Server
    #[ORM\ManyToOne(targetEntity: Server::class, inversedBy: 'rooms')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Server $server = null;

    #[ORM\Column(type: 'string', length: 255)]
    private ?string $name = null;

    // couleur hex (ex: #ff00aa) - nullable
    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private ?string $color = null;

    // purpose / description du channel
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $purpose = null;

    // numéro d'ordre (step)
    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private int $stepNumber = 0;

    #[ORM\Column(type: 'datetime')]
    private \DateTimeInterface $createdAt;

    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();
    }

    // --- getters / setters ---
    public function getId(): ?int { return $this->id; }

    public function getServer(): ?Server { return $this->server; }
    public function setServer(?Server $server): self { $this->server = $server; return $this; }

    public function getName(): ?string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }

    public function getColor(): ?string { return $this->color; }
    public function setColor(?string $color): self { $this->color = $color; return $this; }

    public function getPurpose(): ?string { return $this->purpose; }
    public function setPurpose(?string $purpose): self { $this->purpose = $purpose; return $this; }

    public function getStepNumber(): int { return $this->stepNumber; }
    public function setStepNumber(int $stepNumber): self { $this->stepNumber = $stepNumber; return $this; }

    public function getCreatedAt(): \DateTimeInterface { return $this->createdAt; }
    public function setCreatedAt(\DateTimeInterface $createdAt): self { $this->createdAt = $createdAt; return $this; }
}
