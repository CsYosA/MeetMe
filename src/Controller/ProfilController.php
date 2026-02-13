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
    public function editer(Request $request, EntityManagerInterface $em): Response
    {
        /** @var \App\Entity\Utilisateur $user */
        $user = $this->getUser();

        // On vérifie si l'utilisateur a déjà un profil
        $profil = $user->getProfil();

        // Si non, on en crée un nouveau vide et on le lie à l'utilisateur
        if (!$profil) {
            $profil = new Profil();
            $profil->setIdUtilisateur($user); // Liaison importante entre Profil et Utilisateur
            $user->setProfil($profil);
        }

        // Création du formulaire
        $form = $this->createForm(ProfilType::class, $profil);
        $form->handleRequest($request);

        // Si le formulaire est soumis et valide
        if ($form->isSubmitted() && $form->isValid()) {
            
            // On sauvegarde en base de données
            $em->persist($profil);
            $em->flush();

            $this->addFlash('success', 'Votre profil a été mis à jour avec succès !');

            // On redirige vers la même page (ou ailleurs selon le  choix de l'utilisateur après la mise à jour)
            return $this->redirectToRoute('app_profil_edit');
        }

        return $this->render('profil/edit.html.twig', [
            'form' => $form->createView(),
        ]);
    }
    #[Route('/profil/photo/ajouter', name: 'app_profil_add_photo')]
public function ajouterPhoto(Request $request, EntityManagerInterface $em, SluggerInterface $slugger): Response
{
    /** @var \App\Entity\Utilisateur $user */
    $user = $this->getUser();
    $profil = $user->getProfil();

    if (!$profil) {
        $this->addFlash('error', 'Veuillez d’abord créer votre profil.');
        return $this->redirectToRoute('app_profil_edit');
    }

    $photo = new Photo();
    $form = $this->createForm(PhotoType::class, $photo);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        /** @var UploadedFile $imageFile */
        $imageFile = $form->get('image')->getData();

        if ($imageFile) {
            // On crée un nom unique : uniqueid + extension (ex: 65abc123.jpg)
            $newFilename = uniqid().'.'.$imageFile->guessExtension();

            // On déplace le fichier dans le dossier configuré
            try {
                $imageFile->move(
                    $this->getParameter('photos_directory'),
                    $newFilename
                );
            } catch (FileException $e) {
                $this->addFlash('error', "Erreur lors de l'upload.");
            }

            // On remplit l'entité Photo
            $photo->setUrl($newFilename);
            $photo->setProfil($profil);
            $photo->setIdProfil($profil); // On remplit les deux relations par sécurité
            $photo->setIdPhoto(rand(1, 999999)); // Si idPhoto est requis en base

            $em->persist($photo);
            $em->flush();

            $this->addFlash('success', 'Photo ajoutée !');
            return $this->redirectToRoute('app_profil_edit');
        }
    }

    return $this->render('profil/add_photo.html.twig', [
        'photoForm' => $form->createView(),
    ]);
}
    
}
