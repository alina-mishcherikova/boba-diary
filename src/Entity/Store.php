<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\StoreRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: StoreRepository::class)]
#[ApiResource(operations: [
    new Get(),
    new GetCollection(),
    new Post(
        security: "is_granted('ROLE_OWNER')",
        securityPostDenormalize: "is_granted('STORE_MANAGE', object)",
        extraProperties: ['throw_on_access_denied' => true],
    ),
    new Patch(
        security: "is_granted('STORE_MANAGE', object)",
        securityPostDenormalize: "is_granted('STORE_MANAGE', object)",
        extraProperties: ['throw_on_access_denied' => true],
    ),
    new Delete(security: "is_granted('STORE_MANAGE', object)"),
])]
class Store
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private ?string $address = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private ?string $city = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $country = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 20)]
    private ?string $postal_code = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image_name = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $inactivated_at = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $hiddenByModeration = false;

    public function isHiddenByModeration(): bool
    {
        return $this->hiddenByModeration;
    }

    public function setHiddenByModeration(bool $hiddenByModeration): static
    {
        $this->hiddenByModeration = $hiddenByModeration;

        return $this;
}


    #[ORM\Column]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[ApiProperty(readable: false)]
    private ?User $created_by = null;

    #[ORM\ManyToOne(inversedBy: 'stores')]
    private ?Currency $currency = null;

    /**
     * @var Collection<int, StoreBubbleTea>
     */
    #[ORM\OneToMany(targetEntity: StoreBubbleTea::class, mappedBy: 'store_id')]
    private Collection $storeBubbleTeas;

    /**
     * @var Collection<int, Report>
     */
    #[ORM\OneToMany(targetEntity: Report::class, mappedBy: 'store')]
    private Collection $reports;

    /**
     * @var Collection<int, DrinkLog>
     */
    #[ORM\OneToMany(targetEntity: DrinkLog::class, mappedBy: 'bubbleStore')]
    private Collection $drinkLogs;

    public function __construct()
    {
        $this->storeBubbleTeas = new ArrayCollection();
        $this->reports = new ArrayCollection();
        $this->drinkLogs = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getaddress(): ?string
    {
        return $this->address;
    }

    public function setaddress(string $address): static
    {
        $this->address = $address;

        return $this;
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    public function setCity(string $city): static
    {
        $this->city = $city;

        return $this;
    }

    public function getCountry(): ?string
    {
        return $this->country;
    }

    public function setCountry(string $country): static
    {
        $this->country = $country;

        return $this;
    }

    public function getPostalCode(): ?string
    {
        return $this->postal_code;
    }

    public function setPostalCode(string $postal_code): static
    {
        $this->postal_code = $postal_code;

        return $this;
    }

    public function getImageUrl(): ?string
    {
        return null === $this->image_name ? null : 'uploads/catalog/'.$this->image_name;
    }

    public function setImageUrl(?string $image_url): static
    {
        $this->image_name = null === $image_url ? null : basename($image_url);

        return $this;
    }

    public function getImageName(): ?string
    {
        return $this->image_name;
    }

    public function setImageName(?string $image_name): static
    {
        $this->image_name = null === $image_name ? null : basename($image_name);

        return $this;
    }

    public function getInactivatedAt(): ?\DateTimeImmutable
    {
        return $this->inactivated_at;
    }

    public function setInactivatedAt(?\DateTimeImmutable $inactivated_at): static
    {
        $this->inactivated_at = $inactivated_at;

        return $this;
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


    // API Platform discovers this getter separately as "createdBy".
    #[ApiProperty(readable: false)]
    public function getCreatedBy(): ?User
    {
        return $this->created_by;
    }

    public function setCreatedBy(?User $created_by): static
    {
        $this->created_by = $created_by;

        return $this;
    }

    public function getCurrency(): ?Currency
    {
        return $this->currency;
    }

    public function setCurrency(?Currency $currency): static
    {
        $this->currency = $currency;

        return $this;
    }

    /**
     * @return Collection<int, StoreBubbleTea>
     */
    public function getStoreBubbleTeas(): Collection
    {
        return $this->storeBubbleTeas;
    }

    public function addStoreBubbleTea(StoreBubbleTea $storeBubbleTea): static
    {
        if (!$this->storeBubbleTeas->contains($storeBubbleTea)) {
            $this->storeBubbleTeas->add($storeBubbleTea);
            $storeBubbleTea->setStoreId($this);
        }

        return $this;
    }

    public function removeStoreBubbleTea(StoreBubbleTea $storeBubbleTea): static
    {
        if ($this->storeBubbleTeas->removeElement($storeBubbleTea)) {
            // set the owning side to null (unless already changed)
            if ($storeBubbleTea->getStoreId() === $this) {
                $storeBubbleTea->setStoreId(null);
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
            $report->setStore($this);
        }

        return $this;
    }

    public function removeReport(Report $report): static
    {
        if ($this->reports->removeElement($report)) {
            // set the owning side to null (unless already changed)
            if ($report->getStore() === $this) {
                $report->setStore(null);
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
            $drinkLog->setBubbleStore($this);
        }

        return $this;
    }

    public function removeDrinkLog(DrinkLog $drinkLog): static
    {
        if ($this->drinkLogs->removeElement($drinkLog)) {
            // set the owning side to null (unless already changed)
            if ($drinkLog->getBubbleStore() === $this) {
                $drinkLog->setBubbleStore(null);
            }
        }

        return $this;
    }
}
