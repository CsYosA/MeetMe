<?php

namespace App\Entity;

use App\Repository\PrefVisibiliteRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PrefVisibiliteRepository::class)]
class PrefVisibilite
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(nullable: true)]
    private ?int $ageMinVisible = null;

    #[ORM\Column(nullable: true)]
    private ?int $ageMaxVisible = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $genreVisible = null;

    #[ORM\Column(nullable: true)]
    private ?int $ageMinRecherche = null;

    #[ORM\Column(nullable: true)]
    private ?int $ageMaxRecherche = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $genreRecherche = null;

    #[ORM\Column(nullable: true)]
    private ?int $distanceMax = null;

    #[ORM\OneToOne(cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?Utilisateur $idUtilisateur = null;

    public function getId(): ?int
    {
        return $this->id;

    }

    public function getAgeMinVisible(): ?int
    {

        return $this->ageMinVisible;
    }

    public function setAgeMinVisible(?int $ageMinVisible): static
    {

        $this->ageMinVisible = $ageMinVisible;

        return $this;
    }

    public function getAgeMaxVisible(): ?int
    {
        return $this->ageMaxVisible;
    }

    public function setAgeMaxVisible(?int $ageMaxVisible): static
    {
        $this->ageMaxVisible = $ageMaxVisible;

        return $this;
    }

    public function getGenreVisible(): ?string
    {
        return $this->genreVisible;
    }

    public function setGenreVisible(?string $genreVisible): static
    {
        $this->genreVisible = $genreVisible;

        return $this;
    }

    public function getAgeMinRecherche(): ?int
    {
        return $this->ageMinRecherche;
    }

    public function setAgeMinRecherche(?int $ageMinRecherche): static
    {
        $this->ageMinRecherche = $ageMinRecherche;

        return $this;
    }

    public function getAgeMaxRecherche(): ?int
    {
        return $this->ageMaxRecherche;
    }

    public function setAgeMaxRecherche(?int $ageMaxRecherche): static
    {
        $this->ageMaxRecherche = $ageMaxRecherche;

        return $this;
    }

    public function getGenreRecherche(): ?string
    {
        return $this->genreRecherche;
    }

    public function setGenreRecherche(?string $genreRecherche): static
    {
        $this->genreRecherche = $genreRecherche;

        return $this;
    }

    public function getDistanceMax(): ?int
    {
        return $this->distanceMax;
    }

    public function setDistanceMax(?int $distanceMax): static
    {
        $this->distanceMax = $distanceMax;

        return $this;
    }

    public function getIdUtilisateur(): ?Utilisateur
    {
        return $this->idUtilisateur;
    }

    public function setIdUtilisateur(Utilisateur $idUtilisateur): static
    {
        $this->idUtilisateur = $idUtilisateur;

        return $this;
    }
}
