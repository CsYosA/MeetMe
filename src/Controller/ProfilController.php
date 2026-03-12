<?php

namespace App\Controller;

use App\Entity\Profil;
use App\Form\ProfilType;
use App\Entity\Photo;
use App\Entity\PrefNotification;
use App\Form\PrefNotificationType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface; // Import indispensable

#[IsGranted('ROLE_USER')]
class ProfilController extends AbstractController
{
    #[Route('/profil', name: 'app_profil')]
    public function voir(): Response
    {
        /** @var \App\Entity\Utilisateur $user */
        $user = $this->getUser();
        $profil = $user->getProfil();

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
    ): Response {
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
                            'limit' => 1
                        ]
                    ]);
                    $data = $response->toArray();

                    if (!empty($data['features'])) {
                        $lon = $data['features'][0]['geometry']['coordinates'][0];
                        $lat = $data['features'][0]['geometry']['coordinates'][1];
                        $profil->setLatitude($lat);
                        $profil->setLongitude($lon);
                    }
                } catch (\Exception $e) {
                }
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
                    $photo->setIdProfil($profil); 
                    $photo->setIdPhoto(rand(1, 999999)); 
                    $em->persist($photo);
                }
            }

            $em->persist($profil);
            $em->flush();

            $this->addFlash('success', 'Votre profil a été mis à jour avec vos coordonnées GPS !');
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
        /** @var \App\Entity\Utilisateur $user */
        $user = $this->getUser();
        $prefs = $user->getPrefNotification();

        if (!$prefs) {
            $prefs = new PrefNotification();
            $prefs->setIdUtilisateur($user);
            $prefs->setIdNotif(rand(1, 999999)); 
        }

        $form = $this->createForm(PrefNotificationType::class, $prefs);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($prefs);
            $em->flush(); 
            $this->addFlash('success', 'Vos préférences de notifications ont été mises à jour.');   
            return $this->redirectToRoute('app_profil'); 
        }

        return $this->render('profil/notifications.html.twig', [
            'form' => $form->createView(),
        ]);
    }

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
