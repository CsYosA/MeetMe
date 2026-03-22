<?php

namespace App\Repository;

use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Utilisateur>
 */
class UtilisateurRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Utilisateur::class);
    }

    /**
     * @return Utilisateur[]
     */
    public function findVerifiedUsers(?int $excludeUserId = null, array $excludedUserIds = []): array
    {
        $qb = $this->createQueryBuilder('u')
            ->andWhere('u.is_verified = :verified')
            ->setParameter('verified', true)
            ->orderBy('u.pseudo', 'ASC');

        if (null !== $excludeUserId) {
            $qb->andWhere('u.id != :excludeUserId')
                ->setParameter('excludeUserId', $excludeUserId);
        }

        $excludedUserIds = array_values(array_unique(array_filter(array_map('intval', $excludedUserIds))));
        if ($excludedUserIds !== []) {
            $qb->andWhere('u.id NOT IN (:excludedUserIds)')
                ->setParameter('excludedUserIds', $excludedUserIds);
        }

        $users = $qb->getQuery()->getResult();

        return array_values(array_filter($users, static function (Utilisateur $user): bool {
            $roles = $user->getRoles();

            return !in_array('ROLE_ADMIN', $roles, true) && !in_array('ROLE_MODERATOR', $roles, true);
        }));
    }

    //    /**
    //     * @return Utilisateur[] Returns an array of Utilisateur objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('u')
    //            ->andWhere('u.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('u.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Utilisateur
    //    {
    //        return $this->createQueryBuilder('u')
    //            ->andWhere('u.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
