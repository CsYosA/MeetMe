<?php

namespace App\Controller;

use App\Entity\Signalement;
use App\Entity\Utilisateur;
use App\Form\SignalementType;
use App\Repository\SignalementRepository;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class SignalementController extends AbstractController
{
    #[IsGranted('ROLE_USER')]
    #[Route('/signalement/utilisateur/{id}', name: 'app_signalement_new', requirements: ['id' => '\d+'])]
    public function new(int $id,Request $request,EntityManagerInterface $entityManager,SignalementRepository $signalementRepository,UtilisateurRepository $utilisateurRepository) {
        $cible = $utilisateurRepository->find($id);
        // Si l'utilisateur ciblé n'existe pas on redirige vers la page de découverte avec un message d'erreur
        // Permet d'éviter des erreurs si quelqu'un change l'URL de signalement à la main
        if (!$cible instanceof Utilisateur) { 
            $this->addFlash('warning', 'Utilisateur inexistant.');

            return $this->redirectToRoute('app_discover');
        }

        $currentUser = $this->getUser();

        if (!$currentUser instanceof Utilisateur) {
            throw $this->createAccessDeniedException();
        }
        // Cas : essai de signaler soi-même
        if ($currentUser->getId() === $cible->getId()) {
            $this->addFlash('warning', 'Vous ne pouvez pas vous signaler vous-meme.');

            return $this->redirectToRoute('app_discover');
        }
        // Cas : essai de signaler un utilisateur déjà qu'il a déjà signalé
        if ($signalementRepository->alreadyReportedTarget($currentUser, $cible)) {
            $this->addFlash('warning', 'Vous avez déjà signalé ce compte/contenu.');

            return $this->redirectToRoute('app_discover');
        }

        $signalement = new Signalement();
        $form = $this->createForm(SignalementType::class, $signalement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($signalementRepository->alreadyReportedTarget($currentUser, $cible)) {
                $this->addFlash('warning', 'Vous avez déjà signalé ce compte/contenu.');

                return $this->redirectToRoute('app_discover');
            }

            $signalement->setAuteur($currentUser);
            $signalement->setCible($cible);
            $signalement->setDateCreation(new \DateTimeImmutable());
            $signalement->setStatut('nouveau');

            $entityManager->persist($signalement);
            $entityManager->flush();

            $this->addFlash('success', 'Votre signalement a bien été envoyé.');

            return $this->redirectToRoute('app_discover');
        }

        return $this->render('signalement/demande_Signalement.html.twig', [
            'cible' => $cible,
            'form' => $form->createView(),
        ]);
    }
}
