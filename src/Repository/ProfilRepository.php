<?php

namespace App\Repository;

use App\Entity\Profil;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;


class ProfilRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Profil::class);
    }
    public function search(array $filters,$currentUser = null)
{
    $qb = $this->createQueryBuilder('p');

    if ($currentUser) {
        $qb->andWhere('p.idUtilisateur != :user')
           ->setParameter('user', $currentUser);
    }
   
    if (!empty($filters['ageMin'])) {
        $dateMax = new \DateTime();
        $dateMax->modify('-' . $filters['ageMin'] . ' years');
        $qb->andWhere('p.dateNaissance <= :dateMax')
           ->setParameter('dateMax', $dateMax);
    }

    if (!empty($filters['ageMax'])) {
        $dateMin = new \DateTime();
        $dateMin->modify('-' . ($filters['ageMax'] + 1) . ' years');
        $qb->andWhere('p.dateNaissance >= :dateMin')
           ->setParameter('dateMin', $dateMin);
    }

    if (!empty($filters['genres'])) {
        $qb->andWhere('p.genre IN (:genres)')
           ->setParameter('genres', $filters['genres']);
    }

    return $qb->getQuery()->getResult();
}

    //    /**
    //     * @return Profil[] Returns an array of Profil objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('p.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Profil
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
