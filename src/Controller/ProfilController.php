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

            // On redirige vers la  page du profil 
            return $this->redirectToRoute('app_profil');
        }

        return $this->render('profil/edit.html.twig', [
            'form' => $form->createView(),
        ]);
    }
   
    
}
