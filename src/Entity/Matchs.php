<?php

namespace App\Entity;

use App\Repository\MatchsRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MatchsRepository::class)]
class Matchs
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?int $idMatch = null;

 

    #[ORM\Column(nullable: true)]
    private ?bool $actif = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTime $dateMatch = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')] 
    private ?Utilisateur $userA_id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]    private ?Utilisateur $userB_id = null;

    #[ORM\OneToOne(mappedBy: 'idMatch', cascade: ['persist', 'remove'])]
    private ?Conversation $conversation = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIdMatch(): ?int
    {
        return $this->idMatch;
    }

    public function setIdMatch(int $idMatch): static
    {
        $this->idMatch = $idMatch;

        return $this;
    }

 

    public function isActif(): ?bool
    {
        return $this->actif;
    }

    public function setActif(?bool $actif): static
    {
        $this->actif = $actif;

        return $this;
    }

    public function getDateMatch(): ?\DateTime
    {
        return $this->dateMatch;
    }

    public function setDateMatch(?\DateTime $dateMatch): static
    {
        $this->dateMatch = $dateMatch;

        return $this;
    }

    public function getUserAId(): ?Utilisateur
    {
        return $this->userA_id;
    }

    public function setUserAId(?Utilisateur $userA_id): static
    {
        $this->userA_id = $userA_id;

        return $this;
    }

    public function getUserBId(): ?Utilisateur
    {
        return $this->userB_id;
    }

    public function setUserBId(?Utilisateur $userB_id): static
    {
        $this->userB_id = $userB_id;

        return $this;
    }

    public function getConversation(): ?Conversation
    {
        return $this->conversation;
    }

    public function setConversation(Conversation $conversation): static
    {
        // set the owning side of the relation if necessary
        if ($conversation->getIdMatch() !== $this) {
            $conversation->setIdMatch($this);
        }

        $this->conversation = $conversation;

        return $this;
    }
}
