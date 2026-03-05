<?php

namespace App\Entity;

use App\Repository\UtilisateurRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use App\Entity\AppNotification;

#[ORM\Entity(repositoryClass: UtilisateurRepository::class)]
#[UniqueEntity(fields: ['email'], message: 'There is already an account with this email')]
#[UniqueEntity(fields: ['pseudo'], message: 'This username is already taken.')]
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $email = null;

    #[ORM\Column(length: 255, unique: true)]
    private ?string $pseudo = null;

    #[ORM\Column(length: 255)]
    private ?string $mdp = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $etatCompte = null;

    #[ORM\OneToOne(mappedBy: 'idUtilisateur', cascade: ['persist', 'remove'])]
    private ?Profil $profil = null;

    #[ORM\OneToOne(mappedBy: 'idUtilisateur', cascade: ['persist', 'remove'])]
    private ?PrefNotification $prefNotification = null;

    /**
     * @var Collection<int, Blocage>
     */
    #[ORM\OneToMany(targetEntity: Blocage::class, mappedBy: 'bloqueurId', orphanRemoval: true)]
    private Collection $bloqueur;

    /**
     * @var Collection<int, Blocage>
     */
    #[ORM\OneToMany(targetEntity: Blocage::class, mappedBy: 'bloqueId', orphanRemoval: true)]
    private Collection $bloque;

    /**
     * @var Collection<int, Like>
     */
    #[ORM\OneToMany(targetEntity: Like::class, mappedBy: 'sourceUserId', orphanRemoval: true)]
    private Collection $sourceLike;

    /**
     * @var Collection<int, Like>
     */
    #[ORM\OneToMany(targetEntity: Like::class, mappedBy: 'targetUserId', orphanRemoval: true)]
    private Collection $targetLike;

    #[ORM\Column(options: ['default' => false])]
    private bool $is_verified = false;
    #[ORM\Column(type: 'json')]
    private array $roles = [];

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $piece_identite_path = null;
    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $inscriptionDecisionAt = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $inscriptionDecisionBy = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $inscriptionMotif = null;

    /**
     * @var Collection<int, AppNotification>
     */
    #[ORM\OneToMany(targetEntity: AppNotification::class, mappedBy: 'user', orphanRemoval: true)]
    private Collection $appNotifications;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $derniereActiviteAt = null;







    public function __construct()
    {
        $this->bloqueur = new ArrayCollection();
        $this->bloque = new ArrayCollection();
        $this->sourceLike = new ArrayCollection();
        $this->targetLike = new ArrayCollection();
        $this->appNotifications = new ArrayCollection();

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

    public function getPseudo(): ?string
    {
        return $this->pseudo;
    }

    public function setPseudo(string $pseudo): static
    {
        $this->pseudo = $pseudo;

        return $this;
    }

    public function getMdp(): ?string
    {
        return $this->mdp;
    }

    public function setMdp(string $mdp): static
    {
        $this->mdp = $mdp;

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    public function getRoles(): array
    {
        $roles = $this->roles ?? [];
        $roles[] = 'ROLE_USER';
        return array_values(array_unique($roles));
    }
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;
        return $this;
    }

    public function eraseCredentials(): void
    {
        // No transient sensitive data stored on the user.
    }

    public function getPassword(): ?string
    {
        return $this->mdp;
    }

    public function setPassword(string $password): static
    {
        $this->mdp = $password;

        return $this;
    }

    public function getEtatCompte(): ?string
    {
        return $this->etatCompte;
    }

    public function setEtatCompte(?string $etatCompte): static
    {
        $this->etatCompte = $etatCompte;

        return $this;
    }

    public function getProfil(): ?Profil
    {
        return $this->profil;
    }

    public function setProfil(Profil $profil): static
    {
        // set the owning side of the relation if necessary
        if ($profil->getIdUtilisateur() !== $this) {
            $profil->setIdUtilisateur($this);
        }

        $this->profil = $profil;

        return $this;
    }

    public function getPrefNotification(): ?PrefNotification
    {
        return $this->prefNotification;
    }

    public function setPrefNotification(PrefNotification $prefNotification): static
    {
        // set the owning side of the relation if necessary
        if ($prefNotification->getIdUtilisateur() !== $this) {
            $prefNotification->setIdUtilisateur($this);
        }

        $this->prefNotification = $prefNotification;

        return $this;
    }

    /**
     * @return Collection<int, Blocage>
     */
    public function getBloqueur(): Collection
    {
        return $this->bloqueur;
    }

    public function addBloqueur(Blocage $bloqueur): static
    {
        if (!$this->bloqueur->contains($bloqueur)) {
            $this->bloqueur->add($bloqueur);
            $bloqueur->setBloqueurId($this);
        }

        return $this;
    }

    public function removeBloqueur(Blocage $bloqueur): static
    {
        if ($this->bloqueur->removeElement($bloqueur)) {
            // set the owning side to null (unless already changed)
            if ($bloqueur->getBloqueurId() === $this) {
                $bloqueur->setBloqueurId(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Blocage>
     */
    public function getBloque(): Collection
    {
        return $this->bloque;
    }

    public function addBloque(Blocage $bloque): static
    {
        if (!$this->bloque->contains($bloque)) {
            $this->bloque->add($bloque);
            $bloque->setBloqueId($this);
        }

        return $this;
    }

    public function removeBloque(Blocage $bloque): static
    {
        if ($this->bloque->removeElement($bloque)) {
            // set the owning side to null (unless already changed)
            if ($bloque->getBloqueId() === $this) {
                $bloque->setBloqueId(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Like>
     */
    public function getSourceLike(): Collection
    {
        return $this->sourceLike;
    }

    public function addSourceLike(Like $sourceLike): static
    {
        if (!$this->sourceLike->contains($sourceLike)) {
            $this->sourceLike->add($sourceLike);
            $sourceLike->setSourceUserId($this);
        }

        return $this;
    }

    public function removeSourceLike(Like $sourceLike): static
    {
        if ($this->sourceLike->removeElement($sourceLike)) {
            // set the owning side to null (unless already changed)
            if ($sourceLike->getSourceUserId() === $this) {
                $sourceLike->setSourceUserId(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Like>
     */
    public function getTargetLike(): Collection
    {
        return $this->targetLike;
    }

    public function addTargetLike(Like $targetLike): static
    {
        if (!$this->targetLike->contains($targetLike)) {
            $this->targetLike->add($targetLike);
            $targetLike->setTargetUserId($this);
        }

        return $this;
    }

    public function removeTargetLike(Like $targetLike): static
    {
        if ($this->targetLike->removeElement($targetLike)) {
            // set the owning side to null (unless already changed)
            if ($targetLike->getTargetUserId() === $this) {
                $targetLike->setTargetUserId(null);
            }
        }

        return $this;
    }

    public function isVerified(): bool
    {
        return $this->is_verified;
    }

    public function setIsVerified(bool $is_verified): static
    {
        $this->is_verified = $is_verified;

        return $this;
    }

    public function getPieceIdentitePath(): ?string
    {
        return $this->piece_identite_path;
    }

    public function setPieceIdentitePath(?string $piece_identite_path): static
    {
        $this->piece_identite_path = $piece_identite_path;

        return $this;
    }

    public function getInscriptionDecisionAt(): ?\DateTimeImmutable{
        return $this->inscriptionDecisionAt;
    }
    public function setInscriptionDecisionAt(?\DateTimeImmutable $inscriptionDecisionAt): static
    {
        $this->inscriptionDecisionAt = $inscriptionDecisionAt;
        return $this;
    }
    public function getInscriptionDecisionBy(): ?string{
        return $this->inscriptionDecisionBy;

    }

    public function setInscriptionDecisionBy(?string $inscriptionDecisionBy): static{
        $this->inscriptionDecisionBy = $inscriptionDecisionBy;
        return $this;


    }
    public function getInscriptionMotif(): ?string{
        return $this->inscriptionMotif;
    }
    public function setInscriptionMotif(?string $inscriptionMotif): static{
        $this->inscriptionMotif = $inscriptionMotif;
        return $this;
    }

    /**
     * @return Collection<int, AppNotification>
     */
    public function getAppNotifications(): Collection
    {
        return $this->appNotifications;
    }

    public function addAppNotification(AppNotification $appNotification): static
    {
        if (!$this->appNotifications->contains($appNotification)) {
            $this->appNotifications->add($appNotification);
            $appNotification->setUser($this);
        }

        return $this;
    }

    public function removeAppNotification(AppNotification $appNotification): static
    {
        if ($this->appNotifications->removeElement($appNotification)) {
            // set the owning side to null (unless already changed)
            if ($appNotification->getUser() === $this) {
                $appNotification->setUser(null);
            }
        }

        return $this;
    }

    public function getDerniereActiviteAt(): ?\DateTime
    {
        return $this->derniereActiviteAt;
    }

    public function setDerniereActiviteAt(?\DateTime $derniereActiviteAt): static
    {
        $this->derniereActiviteAt = $derniereActiviteAt;

        return $this;
    }}



