<?php

namespace App\Entity;

use App\Repository\SocialLinkRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SocialLinkRepository::class)]
class SocialLink
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $application = null;

    #[ORM\Column(length: 255)]
    private ?string $link = null;

    #[ORM\Column(length: 255)]
    private ?string $user = null; // or relation if you have User entity

    public function getId(): ?int { return $this->id; }

    public function getApplication(): ?string { return $this->application; }
    public function setApplication(string $application): self {
        $this->application = $application;
        return $this;
    }

    public function getLink(): ?string { return $this->link; }
    public function setLink(string $link): self {
        $this->link = $link;
        return $this;
    }

    public function getUser(): ?string { return $this->user; }
    public function setUser(string $user): self {
        $this->user = $user;
        return $this;
    }
}
