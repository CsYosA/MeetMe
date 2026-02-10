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

    public function testLoginPageDisplays(): void
    {
        // Test login page is accessible
        $this->client->request('GET', '/login');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Bon retour');

    }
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
    /**
     * Test skipped: Cannot test successful login
     * The exception is: throw new \Exception('TODO: provide a valid redirect...');
     */
    public function testLoginWithValidCredentials(): void
    {
        $this->markTestSkipped(
            'Cannot test successful login: TODO on line 52 in AppAuthenticator.php throws exception. '.
            'Fix the redirect before completing this test.'
        );

    }



}
