<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\Repository\CurrencyRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CurrencyRepository::class)]
#[ApiResource(operations: [
    new Get(),
    new GetCollection(),
    new Post(stateless: false, security: "is_granted('ROLE_ADMIN')"),
    new Put(stateless: false, security: "is_granted('ROLE_ADMIN')"),
    new Patch(stateless: false, security: "is_granted('ROLE_ADMIN')"),
    new Delete(stateless: false, security: "is_granted('ROLE_ADMIN')"),
])]
class Currency
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 3)]
    private ?string $code = null;

    #[ORM\Column(length: 50)]
    private ?string $name = null;

    #[ORM\Column(length: 10)]
    private ?string $symbol = null;

    #[ORM\Column]
    private ?bool $is_active = null;

    /**
     * @var Collection<int, Store>
     */
    #[ORM\OneToMany(targetEntity: Store::class, mappedBy: 'currency')]
    private Collection $stores;

    /**
     * @var Collection<int, DrinkLog>
     */
    #[ORM\OneToMany(targetEntity: DrinkLog::class, mappedBy: 'currency')]
    private Collection $drinkLogs;

    public function __construct()
    {
        $this->stores = new ArrayCollection();
        $this->drinkLogs = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;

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

    public function getSymbol(): ?string
    {
        return $this->symbol;
    }

    public function setSymbol(string $symbol): static
    {
        $this->symbol = $symbol;

        return $this;
    }

    public function isActive(): ?bool
    {
        return $this->is_active;
    }

    public function setIsActive(bool $is_active): static
    {
        $this->is_active = $is_active;

        return $this;
    }

    /**
     * @return Collection<int, Store>
     */
    public function getStores(): Collection
    {
        return $this->stores;
    }

    public function addStore(Store $store): static
    {
        if (!$this->stores->contains($store)) {
            $this->stores->add($store);
            $store->setCurrency($this);
        }

        return $this;
    }

    public function removeStore(Store $store): static
    {
        if ($this->stores->removeElement($store)) {
            // set the owning side to null (unless already changed)
            if ($store->getCurrency() === $this) {
                $store->setCurrency(null);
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
            $drinkLog->setCurrency($this);
        }

        return $this;
    }

    public function removeDrinkLog(DrinkLog $drinkLog): static
    {
        if ($this->drinkLogs->removeElement($drinkLog)) {
            // set the owning side to null (unless already changed)
            if ($drinkLog->getCurrency() === $this) {
                $drinkLog->setCurrency(null);
            }
        }

        return $this;
    }
}
