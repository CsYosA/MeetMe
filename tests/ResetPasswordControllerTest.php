<?php

namespace App\Tests;

use App\Entity\Utilisateur;
use App\Entity\ResetPasswordRequest;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ResetPasswordControllerTest extends WebTestCase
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

        // 1. Nettoyage des requêtes de mot de passe (pour éviter l'erreur de clé étrangère)
        $resetRepo = $this->em->getRepository(ResetPasswordRequest::class);
        foreach ($resetRepo->findAll() as $request) {
            $this->em->remove($request);
        }
        $this->em->flush();

        // 2. Nettoyage des utilisateurs
        foreach ($this->userRepository->findAll() as $user) {
            $this->em->remove($user);
        }
        $this->em->flush();
    }

    public function testResetPasswordController(): void
    {
        // Création de l'utilisateur avec le PSEUDO (obligatoire dans ton code)
        $user = (new Utilisateur())
            ->setEmail('me@example.com')
            ->setPseudo('GhadaTest')
            ->setPassword('password-temporaire')
        ;
        $this->em->persist($user);
        $this->em->flush();

        // 1. Page de demande
        $this->client->request('GET', '/reset-password');
        self::assertResponseIsSuccessful();
        // On vérifie le titre que ton ordi a trouvé : "App Rencontre"
self::assertPageTitleContains('Réinitialiser votre mot de passe');
        // 2. Envoi du mail (Vérifie que le bouton s'appelle bien 'Envoyer')
        $this->client->submitForm('Envoyer', [
            'reset_password_request_form[email]' => 'me@example.com',
        ]);

        // 3. Vérification de l'email
        self::assertEmailCount(1);
        $messages = $this->getMailerMessages();
        self::assertEmailAddressContains($messages[0], 'to', 'me@example.com');

        // 4. Redirection vers la page de confirmation
        self::assertResponseRedirects('/reset-password/check-email');
        $crawler = $this->client->followRedirect();
        
        // On vérifie le titre de la page de confirmation
        self::assertPageTitleContains('App Rencontre');

        // 5. Récupération du lien dans l'email
        $emailBody = $messages[0]->toString();
        preg_match('#(/reset-password/reset/[a-zA-Z0-9]+)#', $emailBody, $resetLink);
        
        $this->client->request('GET', $resetLink[1]);
        self::assertResponseRedirects('/reset-password/reset');
        $this->client->followRedirect();

        // 6. Nouveau mot de passe (Vérifie que le bouton s'appelle bien 'Réinitialiser le mot de passe')
// Ligne 82 de ton test
$this->client->submitForm('Reset password', [
    'change_password_form[plainPassword][first]' => 'newStrongPassword123',
    'change_password_form[plainPassword][second]' => 'newStrongPassword123',
]);

        self::assertResponseRedirects('/');

        // 7. Vérification finale en base de données
        $user = $this->userRepository->findOneBy(['email' => 'me@example.com']);
        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertTrue($passwordHasher->isPasswordValid($user, 'newStrongPassword123'));
    }
}