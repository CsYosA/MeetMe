<?php

namespace App\Repository;

use App\Entity\Blocage;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Blocage>
 */
class BlocageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Blocage::class);
    }

    /**
     * Retourne tous les IDs à exclure pour un utilisateur:
     * les personnes qu'il a bloquées et celles qui l'ont bloqué.
     *
     * @return int[]
     */
    public function findBlockedIdsByUser(Utilisateur $user): array
    {
        $blockedByUser = $this->createQueryBuilder('b')
            ->select('IDENTITY(b.bloqueId) AS userId')
            ->andWhere('b.bloqueurId = :user')
            ->andWhere('(b.actif = :actif OR b.actif IS NULL)')
            ->setParameter('user', $user)
            ->setParameter('actif', true)
            ->getQuery()
            ->getArrayResult();

        $blockingUser = $this->createQueryBuilder('b')
            ->select('IDENTITY(b.bloqueurId) AS userId')
            ->andWhere('b.bloqueId = :user')
            ->andWhere('(b.actif = :actif OR b.actif IS NULL)')
            ->setParameter('user', $user)
            ->setParameter('actif', true)
            ->getQuery()
            ->getArrayResult();

        $ids = [];
        foreach (array_merge($blockedByUser, $blockingUser) as $row) {
            $id = (int) ($row['userId'] ?? 0);
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    public function isBlockedEitherWay(Utilisateur $userA, Utilisateur $userB): bool
    {
        $count = $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->andWhere(
                '(b.bloqueurId = :userA AND b.bloqueId = :userB) OR (b.bloqueurId = :userB AND b.bloqueId = :userA)'
            )
            ->andWhere('(b.actif = :actif OR b.actif IS NULL)')
            ->setParameter('userA', $userA)
            ->setParameter('userB', $userB)
            ->setParameter('actif', true)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $count > 0;
    }

    public function findActiveByPair(Utilisateur $bloqueur, Utilisateur $bloque): ?Blocage
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.bloqueurId = :bloqueur')
            ->andWhere('b.bloqueId = :bloque')
            ->andWhere('(b.actif = :actif OR b.actif IS NULL)')
            ->setParameter('bloqueur', $bloqueur)
            ->setParameter('bloque', $bloque)
            ->setParameter('actif', true)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @return Blocage[]
     */
    public function findBlockedUsersByBlocker(Utilisateur $bloqueur): array
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.bloqueurId = :bloqueur')
            ->andWhere('(b.actif = :actif OR b.actif IS NULL)')
            ->setParameter('bloqueur', $bloqueur)
            ->setParameter('actif', true)
            ->orderBy('b.dateBlocage', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
