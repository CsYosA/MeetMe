<?php

namespace App\Controller;

use App\Entity\Profil;
use App\Form\ProfilType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Photo;
use App\Form\PhotoType;
use Symfony\Component\String\Slugger\SluggerInterface;

use App\Entity\PrefNotification;
use App\Form\PrefNotificationType;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[IsGranted('ROLE_USER')] // Il faut être connecté
class ProfilController extends AbstractController
{
    
#[Route('/profil', name: 'app_profil')]
    public function voir(): Response
    {
        /** @var \App\Entity\Utilisateur $user */
        $user = $this->getUser();
        $profil = $user->getProfil();

        // Si l'utilisateur n'a pas encore de profil, on le redirige vers la création
        if (!$profil) {
            $this->addFlash('info', 'Vous n\'avez pas encore de profil. Créez-le ici !');
            return $this->redirectToRoute('app_profil_edit');
        }

        return $this->render('profil/voir.html.twig', [
            'user' => $user,
            'profil' => $profil,
        ]);
    }


#[Route('/profil/editer', name: 'app_profil_edit')]
public function editer(
    Request $request,
    EntityManagerInterface $em,
    SluggerInterface $slugger,
    HttpClientInterface $client
): Response
{
    /** @var \App\Entity\Utilisateur $user */
    $user = $this->getUser();
    $profil = $user->getProfil();

    if (!$profil) {
        $profil = new Profil();
        $profil->setIdUtilisateur($user);
        $user->setProfil($profil);
    }

    $form = $this->createForm(ProfilType::class, $profil);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        $ville = $profil->getVille();
        if ($ville) {
            try {
                $response = $client->request('GET', 'https://api-adresse.data.gouv.fr/search/', [
                    'query' => [
                        'q' => $ville,
                        'type' => 'municipality',
                        'limit' => 1,
                    ],
                ]);
                $data = $response->toArray(false);

                if (!empty($data['features'][0]['geometry']['coordinates'])) {
                    $profil->setLongitude((float) $data['features'][0]['geometry']['coordinates'][0]);
                    $profil->setLatitude((float) $data['features'][0]['geometry']['coordinates'][1]);
                } else {
                    $profil->setLatitude(null);
                    $profil->setLongitude(null);
                }
            } catch (\Throwable $exception) {
                // Le profil reste enregistrable même si le géocodage échoue.
            }
        } else {
            $profil->setLatitude(null);
            $profil->setLongitude(null);
        }

        $photoProfilFile = $form->get('photoDeProfilFile')->getData();
        if ($photoProfilFile) {
            $newFilename = uniqid().'-profil.'.$photoProfilFile->guessExtension();

            $photoProfilFile->move(
                $this->getParameter('kernel.project_dir') . '/public/uploads/profil',
                $newFilename
            );

            $profil->setPhotoDeProfil($newFilename);
        }

        $galerieFiles = $form->get('galerieFiles')->getData();
        if ($galerieFiles) {
            foreach ($galerieFiles as $file) {
                $newGalleryFilename = uniqid().'-galerie.'.$file->guessExtension();

                $file->move(
                    $this->getParameter('kernel.project_dir') . '/public/uploads/galerie',
                    $newGalleryFilename
                );

                $photo = new Photo();
                $photo->setUrl($newGalleryFilename);
                $photo->setProfil($profil); 
                $em->persist($photo);
                $photo->setIdProfil($profil); 
        $photo->setIdPhoto(rand(1, 999999)); 
            }
        }

        $em->persist($profil);
        $em->flush();

        $this->addFlash('success', 'Votre profil et vos photos ont été mis à jour !');
        return $this->redirectToRoute('app_profil');
    }

    return $this->render('profil/edit.html.twig', [
        'form' => $form->createView(),
        'profil' => $profil
    ]);
}
   
    #[Route('/profil/notifications', name: 'app_profil_notifications')]
    public function notifications(Request $request, EntityManagerInterface $em): Response
    {
        //On récupère l'utilisateur actuellement connecté
        /** @var \App\Entity\Utilisateur $user */
        $user = $this->getUser();
        
        //On cherche s'il a déjà des préférences enregistrées dans la base
        $prefs = $user->getPrefNotification();

        // S'il n'en a pas (c'est la première fois), on crée une nouvelle ligne pour lui
        if (!$prefs) {
            $prefs = new PrefNotification();
            $prefs->setIdUtilisateur($user);
            //  Entité demande obligatoirement un "idNotif", on génère un nombre aléatoire pour éviter les conflits 
            $prefs->setIdNotif(rand(1, 999999)); 
        }

        //LE FORMULAIRE : On génère le formulaire HTML basé sur la classe PrefNotificationType.
        // On lui passe l'objet $prefs : s'il avait déjà des cases cochées en base, elles seront pré-remplies à l'écran !       
         $form = $this->createForm(PrefNotificationType::class, $prefs);
        $form->handleRequest($request);

        // Si l'utilisateur a cliqué sur "Enregistrer"
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($prefs);
            $em->flush(); 
            $this->addFlash('success', 'Vos préférences de notifications ont été mises à jour.');   
            return $this->redirectToRoute('app_profil'); 
        }

        // On affiche la page HTML 
        return $this->render('profil/notifications.html.twig', [
            'form' => $form->createView(),
        ]);
    }
    /*
    #[Route('/test-email', name: 'app_test_email')]
    public function testEmail(MailerInterface $mailer): Response
    {
        $email = (new Email())
            ->from('ghroumghada@gmail.com') // L'adresse configurée dans le .env
            ->to('nizarouahbi385@gmail.com')  
            ->subject('🎉 Test de notification App Rencontre !')
            ->text('Si tu lis ceci, c\'est que Symfony Mailer fonctionne parfaitement.')
            ->html('<h1>Bravo !</h1><p>Ton système d\'e-mail fonctionne à merveille !</p>');

        $mailer->send($email);

        return new Response('Email envoyé avec succès !.');
    }
        */
    #[Route('/profil/photo/supprimer/{id}', name: 'app_photo_delete')]
    public function supprimerPhoto(Photo $photo, EntityManagerInterface $em): Response
    {
        if ($photo->getProfil() !== $this->getUser()->getProfil()) {
            throw $this->createAccessDeniedException("Vous n'avez pas le droit de supprimer cette photo.");
        }

        $filePath = $this->getParameter('kernel.project_dir') . '/public/uploads/galerie/' . $photo->getUrl();

        if (file_exists($filePath)) {
            unlink($filePath);
        }

        $em->remove($photo);
        $em->flush();

        $this->addFlash('success', 'Photo supprimée de la galerie.');

        return $this->redirectToRoute('app_profil_edit');
    }
}
