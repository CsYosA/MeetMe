<?php

namespace App\Repository;

use App\Entity\Profil;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\Query\ResultSetMappingBuilder;

class ProfilRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Profil::class);
    }

    public function searchWithDistance(array $filters, $currentUser, float $userLat, float $userLon): array
    {
        $em = $this->getEntityManager();
        $rsm = new ResultSetMappingBuilder($em);
        $rsm->addRootEntityFromClassMetadata(Profil::class, 'p');
        $centreIds = $this->extractCentreIds($filters['centresInteret'] ?? []);

        $formula = "(6371 * acos(cos(radians(:lat)) * cos(radians(p.latitude)) * cos(radians(p.longitude) - radians(:lon)) + sin(radians(:lat)) * sin(radians(p.latitude))))";

        $sql = "SELECT DISTINCT p.* FROM profil p 
                INNER JOIN utilisateur u ON p.id_utilisateur_id = u.id ";

        if ($centreIds !== []) {
           
        $sql .= " INNER JOIN profil_centre_interet pci ON pci.profil_id = p.id_profil";        }

        $sql .= " WHERE u.id != :currentUserId";

        if (!empty($filters['ageMin'])) {
            $sql .= " AND p.date_naissance <= :dateMax";
        }
        if (!empty($filters['ageMax'])) {
            $sql .= " AND p.date_naissance >= :dateMin";
        }
        if (!empty($filters['genres'])) {
            $sql .= " AND p.genre IN (:genres)";
        }

        if ($centreIds !== []) {
            $sql .= " AND pci.centre_interet_id IN (:centres)";
        }

        $sql .= " AND p.latitude IS NOT NULL AND p.longitude IS NOT NULL";
        $sql .= " HAVING " . $formula . " <= :distanceMax";
        $sql .= " ORDER BY " . $formula . " ASC";

        $query = $em->createNativeQuery($sql, $rsm);

        $query->setParameter('lat', $userLat);
        $query->setParameter('lon', $userLon);
        $query->setParameter('currentUserId', $currentUser->getId());
        $query->setParameter('distanceMax', $filters['distanceMax'] ?? 250);

        if ($centreIds !== []) {
            $query->setParameter('centres', $centreIds);
        }

        if (!empty($filters['ageMin'])) {
            $query->setParameter('dateMax', (new \DateTime())->modify('-' . $filters['ageMin'] . ' years')->format('Y-m-d'));
        }
        if (!empty($filters['ageMax'])) {
            $query->setParameter('dateMin', (new \DateTime())->modify('-' . ($filters['ageMax'] + 1) . ' years')->format('Y-m-d'));
        }
        if (!empty($filters['genres'])) {
            $query->setParameter('genres', $filters['genres']);
        }

        return $query->getResult();
    }

    public function search(array $filters, $currentUser = null): array
    {
        $qb = $this->createQueryBuilder('p');
        $centreIds = $this->extractCentreIds($filters['centresInteret'] ?? []);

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
        
        if ($centreIds !== []) {
            $qb->join('p.centresInteret', 'c')
               ->andWhere('c.id IN (:centres)')
               ->setParameter('centres', $centreIds);
        }

        return $qb->getQuery()->getResult();
    }
    // renvoi le tableau des id des centres d'interet 
    private function extractCentreIds(iterable $centresInteret): array
    {
        $ids = [];

        foreach ($centresInteret as $centreInteret) {

            $id = $centreInteret->getId() ;

            if ($id !== null && $id !== '') {
                $ids[] = (int) $id;
            }
        }

        return array_values(array_unique($ids));
    }
}
