<?php

namespace App\Repository;

use App\Entity\PrefVisibilite;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PrefVisibilite>
 */
class PrefVisibiliteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PrefVisibilite::class);



    }

    public function findByUtilisateur(Utilisateur $utilisateur): ?PrefVisibilite
    {

        return $this->findOneBy(['idUtilisateur' => $utilisateur]);
    }


}
