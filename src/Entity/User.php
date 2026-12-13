<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
#[UniqueEntity(fields: ['email'], message: 'There is already an account with this email')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    private ?string $email = null;

    /**
     * @var list<string> The user roles
     */
    #[ORM\Column]
    private array $roles = [];

    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $cgu_validated_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $deleted_at = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Please enter a username')]
    #[Assert\Length(max: 255)]
    private ?string $username = null;

    #[ORM\Column]
    private bool $isVerified = false;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Please enter a name')]
    #[Assert\Length(max: 255)]
    private ?string $name = null;

    /**
     * @var Collection<int, BubbleTea>
     */
    #[ORM\OneToMany(targetEntity: BubbleTea::class, mappedBy: 'created_by')]
    #[ORM\OrderBy(['created_at' => 'DESC', 'id' => 'DESC'])]
    private Collection $bubbleTeas;

    /**
     * @var Collection<int, Report>
     */
    #[ORM\OneToMany(targetEntity: Report::class, mappedBy: 'author')]
    private Collection $reports;

    /**
     * @var Collection<int, DrinkLog>
     */
    #[ORM\OneToMany(targetEntity: DrinkLog::class, mappedBy: 'user_id')]
    private Collection $drinkLogs;

    public function __construct()
    {
        $this->bubbleTeas = new ArrayCollection();
        $this->reports = new ArrayCollection();
        $this->drinkLogs = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        if (null === $this->email || '' === $this->email) {
            throw new \LogicException('A user identifier requires an email address.');
        }

        return $this->email;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * Ensure the session doesn't contain actual password hashes by CRC32C-hashing them, as supported since Symfony 7.3.
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0" . self::class . "\0password"] = hash('crc32c', $this->password);
        
        return $data;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->created_at;
    }

    public function setCreatedAt(\DateTimeImmutable $created_at): static
    {
        $this->created_at = $created_at;

        return $this;
    }

    public function getCguValidatedAt(): ?\DateTimeImmutable
    {
        return $this->cgu_validated_at;
    }

    public function setCguValidatedAt(\DateTimeImmutable $cgu_validated_at): static
    {
        $this->cgu_validated_at = $cgu_validated_at;

        return $this;
    }

    public function isVerified(): bool
    {
        return $this->isVerified;
    }

    public function setIsVerified(bool $isVerified): static
    {
        $this->isVerified = $isVerified;

        return $this;
    }

    public function getDeletedAt(): ?\DateTimeImmutable
    {
        return $this->deleted_at;
    }

    public function setDeletedAt(?\DateTimeImmutable $deleted_at): static
    {
        $this->deleted_at = $deleted_at;

        return $this;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(string $username): static
    {
        $this->username = $username;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    /**
     * @return Collection<int, BubbleTea>
     */
    public function getBubbleTeas(): Collection
    {
        return $this->bubbleTeas;
    }

    public function addBubbleTea(BubbleTea $bubbleTea): static
    {
        if (!$this->bubbleTeas->contains($bubbleTea)) {
            $this->bubbleTeas->add($bubbleTea);
            $bubbleTea->setCreatedBy($this);
        }

        return $this;
    }

    public function removeBubbleTea(BubbleTea $bubbleTea): static
    {
        if ($this->bubbleTeas->removeElement($bubbleTea)) {
            // set the owning side to null (unless already changed)
            if ($bubbleTea->getCreatedBy() === $this) {
                $bubbleTea->setCreatedBy(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Report>
     */
    public function getReports(): Collection
    {
        return $this->reports;
    }

    public function addReport(Report $report): static
    {
        if (!$this->reports->contains($report)) {
            $this->reports->add($report);
            $report->setAuthor($this);
        }

        return $this;
    }

    public function removeReport(Report $report): static
    {
        if ($this->reports->removeElement($report)) {
            // set the owning side to null (unless already changed)
            if ($report->getAuthor() === $this) {
                $report->setAuthor(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, DrinkLog>
     */
    public function getDrinkLogs(): Collection
    {
        return $this->drinkLogs;
    }

    public function addDrinkLog(DrinkLog $drinkLog): static
    {
        if (!$this->drinkLogs->contains($drinkLog)) {
            $this->drinkLogs->add($drinkLog);
            $drinkLog->setUserId($this);
        }

        return $this;
    }

    public function removeDrinkLog(DrinkLog $drinkLog): static
    {
        if ($this->drinkLogs->removeElement($drinkLog)) {
            // set the owning side to null (unless already changed)
            if ($drinkLog->getUserId() === $this) {
                $drinkLog->setUserId(null);
            }
        }

        return $this;
    }
}
