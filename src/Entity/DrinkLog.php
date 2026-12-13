<?php

namespace App\Entity;

use App\Repository\DrinkLogRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use App\Enum\Temperature;
use App\Enum\IceLevel;
use App\Enum\SugarLevel;

#[ORM\Entity(repositoryClass: DrinkLogRepository::class)]
class DrinkLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'store_bubble_tea_id', nullable: false)]
    private ?StoreBubbleTea $menuItem = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $consumed_at = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 2, scale: 1)]
    private ?string $rating = null;

    #[ORM\Column(length: 120, nullable: true)]
    #[Assert\Length(max: 120)]
    private ?string $headline = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 5000)]
    private ?string $description = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photo_name = null;


    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    private ?string $paid_price = null;


    #[ORM\Column(type: Types::INTEGER, nullable: true, enumType: Temperature::class)]
    private ?Temperature $temperature = null;

    #[ORM\Column(type: Types::INTEGER, nullable: true, enumType: SugarLevel::class)]
    private ?SugarLevel $sugar_level = null;

    #[ORM\Column(type: Types::INTEGER, nullable: true, enumType: IceLevel::class)]
    private ?IceLevel $ice_level = null;

    #[ORM\ManyToOne(inversedBy: 'drinkLogs')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\ManyToOne(inversedBy: 'drinkLogs')]
    #[ORM\JoinColumn(name: 'paid_currency_id')]
    private ?Currency $currency = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMenuItem(): ?StoreBubbleTea
    {
        return $this->menuItem;
    }

    public function setMenuItem(?StoreBubbleTea $menuItem): static
    {
        $this->menuItem = $menuItem;

        return $this;
    }

    public function getStore(): ?Store
    {
        return $this->menuItem?->getStoreId();
    }

    public function getConsumedAt(): ?\DateTimeImmutable
    {
        return $this->consumed_at;
    }

    public function setConsumedAt(\DateTimeImmutable $consumed_at): static
    {
        $this->consumed_at = $consumed_at;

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

    public function getRating(): ?string
    {
        return $this->rating;
    }

    public function setRating(string $rating): static
    {
        $this->rating = $rating;

        return $this;
    }

    public function getHeadline(): ?string
    {
        return $this->headline;
    }

    public function setHeadline(?string $headline): static
    {
        $this->headline = $headline;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getPhotoUrl(): ?string
    {
        return null === $this->photo_name ? null : 'uploads/diary/'.$this->photo_name;
    }

    public function setPhotoUrl(?string $photo_url): static
    {
        $this->photo_name = null === $photo_url ? null : basename($photo_url);

        return $this;
    }

    public function getPhotoName(): ?string
    {
        return $this->photo_name;
    }

    public function setPhotoName(?string $photo_name): static
    {
        $this->photo_name = null === $photo_name ? null : basename($photo_name);

        return $this;
    }


    public function getPaidPrice(): ?string
    {
        return $this->paid_price;
    }

    public function setPaidPrice(?string $paid_price): static
    {
        $this->paid_price = $paid_price;

        return $this;
    }


    public function getTemperature(): ?Temperature
    {
        return $this->temperature;
    }

    public function setTemperature(?Temperature $temperature): static
    {
        $this->temperature = $temperature;

        return $this;
    }

    public function getSugarLevel(): ?SugarLevel
    {
        return $this->sugar_level;
    }

    public function setSugarLevel(?SugarLevel $sugar_level): static
    {
        $this->sugar_level = $sugar_level;

        return $this;
    }

    public function getIceLevel(): ?IceLevel
    {
        return $this->ice_level;
    }

    public function setIceLevel(?IceLevel $ice_level): static
    {
        $this->ice_level = $ice_level;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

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
}
