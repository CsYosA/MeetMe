<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Repository\UtilisateurRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class DiscoverController extends AbstractController
{
    #[IsGranted('ROLE_USER')]
    #[Route('/discover', name: 'app_discover')]
    public function discover(UtilisateurRepository $utilisateurRepository): Response
    {
        /** @var Utilisateur|null $currentUser */
        $currentUser = $this->getUser();
        // On affiche les utilisateurs vérifiés sauf soi-même 
        $verifiedUsers = $utilisateurRepository->findVerifiedUsers($currentUser?->getId() );

        return $this->render('discover/index.html.twig', [
            'verifiedUsers' => $verifiedUsers,
        ]);
    }
}
