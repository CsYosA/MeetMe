<?php

namespace App\Tests;

use App\Repository\UtilisateurRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class RegistrationControllerTest extends WebTestCase
{
    public function testPageInscriptionSaffiche(): void
    {
        $client = static::createClient();
        $client->request('GET', '/register');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Créer votre compte');
    }

    public function testInscriptionReussieAvecFichier(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/register');

        // 1. Création d'un fichier PNG factice mais valide
        $filename = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test_identite.png';
        
        // On crée un contenu binaire PNG minimaliste pour tromper le validateur de type MIME
        $pngContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        file_put_contents($filename, $pngContent);
        
        $uploadedFile = new UploadedFile(
            $filename,
            'identite.png',
            'image/png',
            null,
            true 
        );

        // 2. Sélection du bouton "Inscription"
        $buttonCrawlerNode = $crawler->selectButton('Inscription');

        // 3. Remplissage du formulaire
        $email = 'test.robot' . uniqid() . '@lorraine.fr';
        $form = $buttonCrawlerNode->form([
            'registration_form[email]' => $email,
            'registration_form[pseudo]' => 'Robot' . rand(1, 100),
            'registration_form[plainPassword]' => 'SecuPass123!', // Respecte les maj/min/spécial
            'registration_form[identityDocument]' => $uploadedFile,
        ]);

        // 4. Soumission
        $client->submit($form);

        // 5. Vérification de la redirection attendue dans RegistrationController
        $this->assertResponseRedirects('/profil/editer');

        // 6. Vérification finale en base de données
        $userRepository = static::getContainer()->get(UtilisateurRepository::class);
        $user = $userRepository->findOneBy(['email' => $email]);
        
        $this->assertNotNull($user);
        $this->assertEquals('EN_ATTENTE_VERIF', $user->getEtatCompte());

        // Nettoyage
        if (file_exists($filename)) {
            unlink($filename);
        }
    }
}