<?php

namespace App\Tests;

use App\Entity\CentreInteret;
use App\Entity\ResetPasswordRequest;
use App\Entity\Utilisateur;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ProfilControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private UtilisateurRepository $userRepository;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $container = static::getContainer();
        $this->em = $container->get('doctrine')->getManager();
        $this->userRepository = $container->get(UtilisateurRepository::class);
        $resetRepo = $this->em->getRepository(ResetPasswordRequest::class);
        foreach ($resetRepo->findAll() as $request) {
            $this->em->remove($request);
        }
        $this->em->flush();

        foreach ($this->userRepository->findAll() as $user) {
            $this->em->remove($user);
        }

        $centreInteretRepo = $this->em->getRepository(CentreInteret::class);
        foreach ($centreInteretRepo->findAll() as $centreInteret) {
            $this->em->remove($centreInteret);
        }

        $this->em->flush();
    }

    public function testEditProfilWorksForAuthenticatedUser(): void
    {
        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        // Création de  l'utilisateur de test
        $user = new Utilisateur();
        $user->setEmail('test@test.com');
        $user->setPseudo('ProfilTest');
        $user->setMdp($passwordHasher->hashPassword(new Utilisateur(), 'password123'));
        $user->setIsVerified(true);
        $user->setEtatCompte('ACTIF');

        $sport = new CentreInteret();
        $sport->setIdCentre(1);
        $sport->setLibelle('Sport');

        $musique = new CentreInteret();
        $musique->setIdCentre(2);
        $musique->setLibelle('Musique');

        $this->em->persist($user);
        $this->em->persist($sport);
        $this->em->persist($musique);
        $this->em->flush();

        $this->client->loginUser($user);
        $this->client->request('GET', '/profil/editer');
        self::assertResponseIsSuccessful(); // Vérifie que la page d'édition du profil est accessible

        $this->client->submitForm('Enregistrer', [
            'profil[dateNaissance]' => '1995-06-15',
            'profil[genre]' => 'Homme',
            'profil[ville]' => 'Paris',
            'profil[quartier]' => '19ème arrondissement',
            'profil[bio]' => 'Bio de test',
            'profil[centreInterets]' => [(string) $sport->getId()],
        ]);

        self::assertResponseRedirects('/profil');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertRouteSame('app_profil');
        self::assertSelectorTextContains('table', 'Paris');

        $this->em->clear();
        $savedUser = $this->userRepository->findOneBy(['email' => 'test@test.com']);
        self::assertNotNull($savedUser);
        // Vérification que les données du profil sont dans la bdd
        $profil = $savedUser->getProfil();
        self::assertNotNull($profil);
        self::assertSame(27, $profil->getAge());
        self::assertSame('Homme', $profil->getGenre());
        self::assertSame('Paris', $profil->getVille());
        self::assertSame('19ème arrondissement', $profil->getQuartier());
        self::assertSame('Bio de test', $profil->getBio());
        self::assertCount(1, $profil->getCentreInterets());
    }
}

