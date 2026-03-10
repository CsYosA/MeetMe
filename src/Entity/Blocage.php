<?php

namespace App\Entity;

use App\Repository\BlocageRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BlocageRepository::class)]
#[ORM\Table(name: 'blocage', uniqueConstraints: [new ORM\UniqueConstraint(name: 'UNIQ_BLOCAGE_BLOCKER_BLOCKED', columns: ['bloqueur_id_id', 'bloque_id_id'])])]
class Blocage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?int $idBlocage = null;



    #[ORM\Column(nullable: true)]
    private ?bool $actif = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTime $dateBlocage = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $raison = null;

    #[ORM\ManyToOne(inversedBy: 'bloqueur')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Utilisateur $bloqueurId = null;

    #[ORM\ManyToOne(inversedBy: 'bloque')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Utilisateur $bloqueId = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIdBlocage(): ?int
    {
        return $this->idBlocage;
    }

    public function setIdBlocage(int $idBlocage): static
    {
        $this->idBlocage = $idBlocage;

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

    public function getDateBlocage(): ?\DateTime
    {
        return $this->dateBlocage;
    }

    public function setDateBlocage(?\DateTime $dateBlocage): static
    {
        $this->dateBlocage = $dateBlocage;

        return $this;
    }

    public function getRaison(): ?string
    {
        return $this->raison;
    }

    public function setRaison(?string $raison): static
    {
        $this->raison = $raison;

        return $this;
    }

    public function getBloqueurId(): ?Utilisateur
    {
        return $this->bloqueurId;
    }

    public function setBloqueurId(?Utilisateur $bloqueurId): static
    {
        $this->bloqueurId = $bloqueurId;

        return $this;
    }

    public function getBloqueId(): ?Utilisateur
    {
        return $this->bloqueId;
    }

    public function setBloqueId(?Utilisateur $bloqueId): static
    {
        $this->bloqueId = $bloqueId;

        return $this;
    }
}
