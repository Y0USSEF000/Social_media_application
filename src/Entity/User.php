<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255)]
    private string $name;

    #[ORM\Column(type: 'string', length: 180, unique: true)]
    private string $email;

    #[ORM\Column(type: 'string')]
    private string $password;

    #[ORM\Column(type: 'string', length: 20)]
    private string $phonenumber;

    #[ORM\Column(type: 'integer')]
    private int $age;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $banner = null;

    #[ORM\Column(type: 'boolean')]
    private bool $sessionActive = false;

    #[ORM\Column(type: "string", length: 7, nullable: true)]
    private ?string $themeColor = null;

    #[ORM\Column(type: 'text', nullable: true)]
private ?string $description = null;
    

    #[ORM\Column(length: 255, nullable: true)]
private ?string $lastName = null;

    private $role;

    

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;
        return $this;
    }

    public function getPhonenumber(): string
    {
        return $this->phonenumber;
    }

    public function setPhonenumber(string $phonenumber): self
    {
        $this->phonenumber = $phonenumber;
        return $this;
    }

    public function getAge(): int
    {
        return $this->age;
    }

    public function setAge(int $age): self
    {
        $this->age = $age;
        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): self
    {
        $this->image = $image;
        return $this;
    }
    

    public function getPassword(): string
    {
        return $this->password;
    }
    

    public function setPassword(string $password): self
    {
        $this->password = $password;
        return $this;
    }

    public function getBanner(): ?string
    {
        return $this->banner;
    }

    public function setBanner(?string $banner): static
    {
        $this->banner = $banner;
        return $this;
    }
    public function getDescription(): ?string
{
    return $this->description;
}

public function setDescription(?string $description): self
{
    $this->description = $description;
    return $this;
}

    public function getLastName(): ?string
{
    return $this->lastName;
}

public function setLastName(?string $lastName): static
{
    $this->lastName = $lastName;

    return $this;
}

    public function up(Schema $schema): void
    {
    $this->addSql('ALTER TABLE user ADD theme_color VARCHAR(7) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
    $this->addSql('ALTER TABLE user DROP theme_color');
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

     public function getRole(): ?string
    {
        return $this->role;
    }
 public function getRoles(): array
    {
        return $this->roles;
        return ['ROLE_USER'];

    }

    public function eraseCredentials(): void
    {
    }

    public function getSalt(): ?string
    {
        return null;
    }

    public function isSessionActive(): bool
    {
        return $this->sessionActive;
    }

    public function setSessionActive(bool $active): self
    {
        $this->sessionActive = $active;
        return $this;
    }


   
    // or if you store roles as array (common for Symfony)
    private $roles = [];

   

}
