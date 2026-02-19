<?php

namespace App\Tests;

use App\Entity\Utilisateur;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class SecurityControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private UtilisateurRepository $userRepository;

    protected function setUp(): void
    {
        $this->client = static::createClient();

        // Ensuring we have a clean database
        $container = static::getContainer();

        /** @var EntityManagerInterface $em */
        $em = $container->get('doctrine')->getManager();
        $this->em = $em;

        $this->userRepository = $container->get(UtilisateurRepository::class);

        foreach ($this->userRepository->findAll() as $user) {
            $this->em->remove($user);

        }

        $this->em->flush();


    }

    // ========================================
    // TEST 1 : Page de login accessible
    // ========================================
    public function testLoginPageDisplays(): void
    {
        // Test login page is accessible
        $this->client->request('GET', '/login');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Bon retour');
    }





    // ========================================
    // TEST 2 : Identifiants invalides
    // Scénario alternatif 3 du CDC
    // ========================================
    public function testLoginWithInvalidCredentials(): void
    {
        // Create a test user
        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user = (new Utilisateur())
            ->setEmail('test@example.com')
            ->setPseudo('TestUser')
            ->setMdp($passwordHasher->hashPassword(new Utilisateur(), 'correct-password'))
            ->setIsVerified(true)
            ->setEtatCompte('ACTIF')
        ;


        $this->em->persist($user);
        $this->em->flush();

        // Try to login with wrong password
        $this->client->request('GET', '/login');


        $this->client->submitForm('Se connecter', [
            'email' => 'test@example.com',
            'password' => 'wrong-password',

        ]);



        // Should redirect back to login
        self::assertResponseRedirects('/login');
        $this->client->followRedirect();


        // Should still be on login page
        self::assertRouteSame('app_login');

    }





    // ========================================
    // TEST 3 : Connexion réussie (compte ACTIF)
    // Scénario principal (étape 5 du CDC)
    // ========================================
    public function testLoginWithValidCredentials(): void
    {

        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = (new Utilisateur())
            ->setEmail('active@example.com')
            ->setPseudo('ActiveUser')
            ->setMdp($passwordHasher->hashPassword(new Utilisateur(), 'password123'))
            ->setIsVerified(true)
            ->setEtatCompte('ACTIF')
        ;
        $this->em->persist($user);
        $this->em->flush();

        $this->client->request('GET', '/login');

        $this->client->submitForm('Se connecter', [
            'email' => 'active@example.com',
            'password' => 'password123',

        ]);


        // Should redirect to home or profile (after successful login)
        self::assertResponseRedirects();


        $crawler = $this->client->followRedirect();

        // Verify user is authenticated
        // Should NOT be on login page anymore
        self::assertNotEquals('app_login', $this->client->getRequest()->attributes->get('_route'));

    }



    // ========================================
    // TEST 4 : Compte EN_ATTENTE_VERIF
    // Scénario alternatif 1 du CDC
    // ========================================
    public function testLoginWithUnverifiedAccount(): void
    {

        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = (new Utilisateur())
            ->setEmail('pending@example.com')
            ->setPseudo('PendingUser')
            ->setMdp($passwordHasher->hashPassword(new Utilisateur(), 'password123'))
            ->setIsVerified(false)
            ->setEtatCompte('EN_ATTENTE_VERIF')

        ;
        $this->em->persist($user);
        $this->em->flush();

        $this->client->request('GET', '/login');

        $this->client->submitForm('Se connecter', [
            'email' => 'pending@example.com',
            'password' => 'password123',

        ]);

        // Should redirect back to login with message
        self::assertResponseRedirects('/login');

        $crawler = $this->client->followRedirect();
        //
        self::assertSelectorExists('.alert');
    }





    // ========================================
    // TEST 5 : Compte BLOQUÉ
    // Scénario alternatif 2 du CDC
    // ========================================
    public function testLoginWithBlockedAccount(): void
    {
        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = (new Utilisateur())
            ->setEmail('blocked@example.com')
            ->setPseudo('BlockedUser')
            ->setMdp($passwordHasher->hashPassword(new Utilisateur(), 'password123'))
            ->setIsVerified(false)
            ->setEtatCompte('BLOQUE')
        ;
        $this->em->persist($user);
        $this->em->flush();

        $this->client->request('GET', '/login');

        $this->client->submitForm('Se connecter', [
            'email' => 'blocked@example.com',
            'password' => 'password123',

        ]);

        // Should redirect back to login with message
        self::assertResponseRedirects('/login');

        $crawler = $this->client->followRedirect();

        // Should display blocked account message
        self::assertSelectorExists('.alert');

    }





    // ========================================
    // TEST 6 : Compte DEMANDE_COMPLEMENT
    // Cas spécial : doit rediriger vers /inscription/document
    // ========================================
    public function testLoginWithComplementRequested(): void
    {
        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = (new Utilisateur())
            ->setEmail('complement@example.com')
            ->setPseudo('ComplementUser')
            ->setMdp($passwordHasher->hashPassword(new Utilisateur(), 'password123'))
            ->setIsVerified(false)
            ->setEtatCompte('DEMANDE_COMPLEMENT')
            ->setInscriptionMotif('Photo floue')
        ;
        $this->em->persist($user);
        $this->em->flush();

        $this->client->request('GET', '/login');

        $this->client->submitForm('Se connecter', [
            'email' => 'complement@example.com',
            'password' => 'password123',
        ]);

        self::assertResponseRedirects('/inscription/document');

        $crawler = $this->client->followRedirect();

        self::assertSelectorTextContains('body', 'Photo floue');


    }



    // ========================================
    // TEST 7 : Compte DESACTIVE (refusé)
    // ========================================
    public function testLoginWithDeactivatedAccount(): void
    {
        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = (new Utilisateur())
            ->setEmail('deactivated@example.com')
            ->setPseudo('DeactivatedUser')
            ->setMdp($passwordHasher->hashPassword(new Utilisateur(), 'password123'))
            ->setIsVerified(false)
            ->setEtatCompte('DESACTIVE')
        ;
        $this->em->persist($user);

        $this->em->flush();

        $this->client->request('GET', '/login');

        $this->client->submitForm('Se connecter', [

            'email' => 'deactivated@example.com',
            'password' => 'password123',

        ]);

        // Should redirect back to login with message
        self::assertResponseRedirects('/login');

        $crawler = $this->client->followRedirect();


        // Should display deactivated account message
        self::assertSelectorExists('.alert');



        
    }
}
