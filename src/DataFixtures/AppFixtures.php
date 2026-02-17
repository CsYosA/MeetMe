<?php

namespace App\DataFixtures;

use App\Entity\CentreInteret;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // La liste des valeurs prédéfinies
        $interets = [
            'Sport', 'Musique', 'Cinéma', 'Voyages', 'Lecture',
            'Jeux Vidéo', 'Cuisine', 'Photographie', 'Nature', 'Tech & Informatique'
        ];

        foreach ($interets as $index => $nom) {
            $centre = new CentreInteret();
            $centre->setIdCentre($index + 1);
            $centre->setLibelle($nom);
            $manager->persist($centre);
        }

        $manager->flush();
    }
}