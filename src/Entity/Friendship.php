<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\FriendshipRepository;

#[ORM\Entity(repositoryClass: FriendshipRepository::class)]
#[ORM\Table(name: 'friendship')]
#[ORM\UniqueConstraint(name: "unique_friendship", columns: ["id_user", "id_friend"])]
class Friendship
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'id_user', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'id_friend', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ?User $friend = null;

    #[ORM\Column(type: 'string', length: 20)]
    private string $status = 'pending';

    // Supprimez complètement la propriété createdAt si elle n'existe pas en base
    // #[ORM\Column(name: 'created_at', type: 'datetime')]
    // private ?\DateTimeInterface $createdAt = null;

    // public function __construct()
    // {
    //     $this->createdAt = new \DateTime();
    // }

    // Getters and setters
    public function getId(): ?int { return $this->id; }

    public function getUser(): ?User { return $this->user; }
    public function setUser(User $user): self { $this->user = $user; return $this; }

    public function getFriend(): ?User { return $this->friend; }
    public function setFriend(User $friend): self { $this->friend = $friend; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): self { $this->status = $status; return $this; }

    // Supprimez aussi les getters/setters pour createdAt
    // public function getCreatedAt(): ?\DateTimeInterface
    // {
    //     return $this->createdAt;
    // }

    // public function setCreatedAt(\DateTimeInterface $createdAt): self
    // {
    //     $this->createdAt = $createdAt;
    //     return $this;
    // }
}