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

    $formula = "(6371 * acos(cos(radians(:lat)) * cos(radians(p.latitude)) * cos(radians(p.longitude) - radians(:lon)) + sin(radians(:lat)) * sin(radians(p.latitude))))";

    $sql = "SELECT DISTINCT p.* FROM profil p 
            INNER JOIN utilisateur u ON p.id_utilisateur_id = u.id ";

    // On utilise tes noms de colonnes : profil_id et centre_interet_id
    if (!empty($filters['centresInteret'])) {
        $sql .= " INNER JOIN profil_centre_interet pci ON pci.profil_id = p.id ";
    }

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

    // Filtre des centres d'intérêt
    if (!empty($filters['centresInteret'])) {
        $sql .= " AND pci.centre_interet_id IN (:centres)";
    }

    $sql .= " AND p.latitude IS NOT NULL AND p.longitude IS NOT NULL";
    $sql .= " HAVING " . $formula . " <= :distanceMax";
    $sql .= " ORDER BY " . $formula . " ASC";

    $query = $em->createNativeQuery($sql, $rsm);

    // Paramètres de base
    $query->setParameter('lat', $userLat);
    $query->setParameter('lon', $userLon);
    $query->setParameter('currentUserId', $currentUser->getId());
    $query->setParameter('distanceMax', $filters['distanceMax'] ?? 250);

    // --- SÉCURITÉ POUR LES CENTRES D'INTÉRÊT ---
    if (!empty($filters['centresInteret'])) {
        $ciIds = [];
        foreach ($filters['centresInteret'] as $ci) {
            // Si c'est un objet CentreInteret, on prend son ID, sinon on garde la valeur
            $ciIds[] = is_object($ci) ? $ci->getId() : $ci;
        }
        $query->setParameter('centres', $ciIds);
    }

    // Autres paramètres optionnels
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
        
        if (!empty($filters['centresInteret'])) {
            $qb->join('p.centresInteret', 'c')
               ->andWhere('c.id IN (:centres)')
               ->setParameter('centres', $filters['centresInteret']);
        }

        return $qb->getQuery()->getResult();
    }
}