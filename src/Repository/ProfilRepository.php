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

public function searchWithDistance(array $filters, $currentUser, float $userLat, float $userLon)
{
    $em = $this->getEntityManager();
    
    $sql = "
        SELECT p.*, u.pseudo, 
        (6371 * acos(cos(radians(:lat)) 
        * cos(radians(p.latitude)) 
        * cos(radians(p.longitude) - radians(:lon)) 
        + sin(radians(:lat)) 
        * sin(radians(p.latitude)))) AS distance 
        FROM profil p
        INNER JOIN utilisateur u ON p.id_utilisateur_id = u.id
        WHERE u.id != :currentUserId
    ";

    if (!empty($filters['ageMin'])) {
        $sql .= " AND p.date_naissance <= :dateMax";
    }
    if (!empty($filters['ageMax'])) {
        $sql .= " AND p.date_naissance >= :dateMin";
    }
    if (!empty($filters['genres'])) {
        $sql .= " AND p.genre IN (:genres)";
    }

    $sql .= " HAVING distance <= :distanceMax ORDER BY distance ASC";

    $rsm = new \Doctrine\ORM\Query\ResultSetMappingBuilder($em);
    $rsm->addRootEntityFromClassMetadata(Profil::class, 'p');
    
    $query = $em->createNativeQuery($sql, $rsm);
    
    $query->setParameter('lat', $userLat);
    $query->setParameter('lon', $userLon);
    $query->setParameter('currentUserId', $currentUser->getId());
    $query->setParameter('distanceMax', $filters['distanceMax'] ?? 50);

    if (!empty($filters['ageMin'])) {
        $dateMax = (new \DateTime())->modify('-' . $filters['ageMin'] . ' years');
        $query->setParameter('dateMax', $dateMax);
    }
    if (!empty($filters['ageMax'])) {
        $dateMin = (new \DateTime())->modify('-' . ($filters['ageMax'] + 1) . ' years');
        $query->setParameter('dateMin', $dateMin);
    }
    if (!empty($filters['genres'])) {
        $query->setParameter('genres', $filters['genres']);
    }

    return $query->getResult();
}

    public function search(array $filters, $currentUser = null)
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
}
