<?php

namespace App\Entity;

use App\Repository\ProfilRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProfilRepository::class)]
class Profil
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_profil')]
    private ?int $idProfil = null;

    // Remplacement de l'âge par la date de naissance
    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $dateNaissance = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $genre = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $ville = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $quartier = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $bio = null;

    #[ORM\Column(length: 255, nullable: true)]
private ?string $photoDeProfil = null;

    #[ORM\OneToOne(inversedBy: 'profil', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?Utilisateur $idUtilisateur = null;

    /**
     * @var Collection<int, Photo>
     */
    #[ORM\OneToMany(targetEntity: Photo::class, mappedBy: 'profil', orphanRemoval: true)]
    private Collection $photos;

    /**
     * @var Collection<int, CentreInteret>
     */
    #[ORM\ManyToMany(targetEntity: CentreInteret::class, inversedBy: 'profils')]
    #[ORM\JoinTable(name: 'profil_centre_interet')]
    #[ORM\JoinColumn(name: 'profil_id', referencedColumnName: 'id_profil', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'centre_interet_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    private Collection $centreInterets;

    #[ORM\Column(nullable: true)]
    private ?float $latitude = null;

    #[ORM\Column(nullable: true)]
    private ?float $longitude = null;

    public function __construct()
    {
        $this->photos = new ArrayCollection();
        $this->centreInterets = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->idProfil;
    }

    public function getIdProfil(): ?int
    {
        return $this->idProfil;
    }


    public function getDateNaissance(): ?\DateTimeInterface
    {
        return $this->dateNaissance;
    }

    public function setDateNaissance(?\DateTimeInterface $dateNaissance): static
    {
        $this->dateNaissance = $dateNaissance;

        return $this;
    }

    public function getAge(): ?int
    {
        if ($this->dateNaissance === null) {
            return null;
        }
        
        $maintenant = new \DateTime();
        return $maintenant->diff($this->dateNaissance)->y;
    }


    public function getGenre(): ?string
    {
        return $this->genre;
    }

    public function setGenre(?string $genre): static
    {
        $this->genre = $genre;

        return $this;
    }

    public function getVille(): ?string
    {
        return $this->ville;
    }

    public function setVille(?string $ville): static
    {
        $this->ville = $ville;

        return $this;
    }

    public function getQuartier(): ?string
    {
        return $this->quartier;
    }

    public function setQuartier(?string $quartier): static
    {
        $this->quartier = $quartier;

        return $this;
    }

    public function getBio(): ?string
    {
        return $this->bio;
    }

    public function setBio(?string $bio): static
    {
        $this->bio = $bio;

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

    /**
     * @return Collection<int, Photo>
     */
    public function getPhotos(): Collection
    {
        return $this->photos;
    }

    public function addPhoto(Photo $photo): static
    {
        if (!$this->photos->contains($photo)) {
            $this->photos->add($photo);
            $photo->setProfil($this);
        }

        return $this;
    }

    public function removePhoto(Photo $photo): static
    {
        if ($this->photos->removeElement($photo)) {
            // set the owning side to null (unless already changed)
            if ($photo->getProfil() === $this) {
                $photo->setProfil(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, CentreInteret>
     */
    public function getCentreInterets(): Collection
    {
        return $this->centreInterets;
    }

    public function addCentreInteret(CentreInteret $centreInteret): static
    {
        if (!$this->centreInterets->contains($centreInteret)) {
            $this->centreInterets->add($centreInteret);
        }

        return $this;
    }

    public function removeCentreInteret(CentreInteret $centreInteret): static
    {
        $this->centreInterets->removeElement($centreInteret);

        return $this;
    }
    public function getPhotoDeProfil(): ?string
{
    return $this->photoDeProfil;
}

public function setPhotoDeProfil(?string $photoDeProfil): static
{
    $this->photoDeProfil = $photoDeProfil;

    return $this;
}

public function getLatitude(): ?float
{
    return $this->latitude;
}

public function setLatitude(?float $latitude): static
{
    $this->latitude = $latitude;

    return $this;
}

public function getLongitude(): ?float
{
    return $this->longitude;
}

public function setLongitude(?float $longitude): static
{
    $this->longitude = $longitude;

    return $this;
}
}
