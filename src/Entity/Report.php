<?php

namespace App\Entity;

use App\Enum\ReportReason;
use App\Repository\ReportRepository;
use App\Enum\ReportStatus;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ReportRepository::class)]
class Report
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'reports')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $author = null;

    #[ORM\Column(enumType: ReportReason::class)]
    #[Assert\NotNull(message: 'Please choose a reason.')]
    private ?ReportReason $reason = null;

    #[ORM\ManyToOne(inversedBy: 'reports')]
    private ?BubbleTea $bubbleTea = null;

    #[ORM\ManyToOne(inversedBy: 'reports')]
    private ?Store $store = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $reviewAt = null;

    #[ORM\ManyToOne]
    private ?User $reviewBy = null;

    #[ORM\Column(enumType: ReportStatus::class)]
    private ReportStatus $status = ReportStatus::Pending;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAuthor(): ?User
    {
        return $this->author;
    }

    public function setAuthor(?User $author): static
    {
        $this->author = $author;

        return $this;
    }

    public function getReason(): ?ReportReason
    {
        return $this->reason;
    }

    public function setReason(ReportReason $reason): static
    {
        $this->reason = $reason;

        return $this;
    }

    public function getBubbleTea(): ?BubbleTea
    {
        return $this->bubbleTea;
    }

    public function setBubbleTea(?BubbleTea $bubbleTea): static
    {
        $this->bubbleTea = $bubbleTea;

        return $this;
    }

    public function getStore(): ?Store
    {
        return $this->store;
    }

    public function setStore(?Store $store): static
    {
        $this->store = $store;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getReviewAt(): ?\DateTimeImmutable
    {
        return $this->reviewAt;
    }

    public function setReviewAt(?\DateTimeImmutable $reviewAt): static
    {
        $this->reviewAt = $reviewAt;

        return $this;
    }

    public function getReviewBy(): ?User
    {
        return $this->reviewBy;
    }

    public function setReviewBy(?User $reviewBy): static
    {
        $this->reviewBy = $reviewBy;

        return $this;
    }

    public function hasExactlyOneTarget(): bool
    {
        return ($this->bubbleTea === null) !== ($this->store === null);
    }
    public function getStatus(): ReportStatus
    {
        return $this->status;
    }

    public function setStatus(ReportStatus $status): static
    {
        $this->status = $status;

        return $this;
    }


}
