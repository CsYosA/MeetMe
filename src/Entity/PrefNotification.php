<?php

namespace App\Entity;

use App\Repository\PrefNotificationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PrefNotificationRepository::class)]
class PrefNotification
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?int $idNotif = null;

    #[ORM\Column(nullable: true)]
    private ?bool $emailActive = null;

    #[ORM\Column(nullable: true)]
    private ?bool $pushActive = null;

    #[ORM\OneToOne(inversedBy: 'prefNotification', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?Utilisateur $idUtilisateur = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIdNotif(): ?int
    {
        return $this->idNotif;
    }

    public function setIdNotif(int $idNotif): static
    {
        $this->idNotif = $idNotif;

        return $this;
    }

    public function isEmailActive(): ?bool
    {
        return $this->emailActive;
    }

    public function setEmailActive(?bool $emailActive): static
    {
        $this->emailActive = $emailActive;

        return $this;
    }

    public function isPushActive(): ?bool
    {
        return $this->pushActive;
    }

    public function setPushActive(?bool $pushActive): static
    {
        $this->pushActive = $pushActive;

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
