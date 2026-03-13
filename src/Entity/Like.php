<?php

namespace App\Entity;

use App\Repository\LikeRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LikeRepository::class)]
#[ORM\Table(name: '`like`')]
class Like
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?int $idLike = null;

  

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTime $dateLike = null;

#[ORM\ManyToOne(targetEntity: Utilisateur::class, inversedBy: 'sourceLike')]
#[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')] 
private ?Utilisateur $sourceUserId = null;

#[ORM\ManyToOne(targetEntity: Utilisateur::class, inversedBy: 'targetLike')]
#[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')] 
private ?Utilisateur $targetUserId = null;

    #[ORM\Column]
    private ?bool $isLike = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIdLike(): ?int
    {
        return $this->idLike;
    }

    public function setIdLike(int $idLike): static
    {
        $this->idLike = $idLike;

        return $this;
    }

  

    public function getDateLike(): ?\DateTime
    {
        return $this->dateLike;
    }

    public function setDateLike(?\DateTime $dateLike): static
    {
        $this->dateLike = $dateLike;

        return $this;
    }

    public function getSourceUserId(): ?Utilisateur
    {
        return $this->sourceUserId;
    }

    public function setSourceUserId(?Utilisateur $sourceUserId): static
    {
        $this->sourceUserId = $sourceUserId;

        return $this;
    }

    public function getTargetUserId(): ?Utilisateur
    {
        return $this->targetUserId;
    }

    public function setTargetUserId(?Utilisateur $targetUserId): static
    {
        $this->targetUserId = $targetUserId;

        return $this;
    }

    public function isLike(): ?bool
    {
        return $this->isLike;
    }

    public function setIsLike(bool $isLike): static
    {
        $this->isLike = $isLike;

        return $this;
    }
}
