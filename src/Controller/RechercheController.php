<?php

namespace App\Controller;

use App\Form\SearchProfilType;
use App\Repository\BlocageRepository;
use App\Repository\ProfilRepository;
use App\Entity\Utilisateur;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class RechercheController extends AbstractController
{
    #[IsGranted('ROLE_USER')]
    #[Route('/recherche', name: 'app_recherche')]
    public function index(
        Request $request,
        ProfilRepository $profilRepository,
        BlocageRepository $blocageRepository
    ): Response {
        $form = $this->createForm(SearchProfilType::class);
        $form->handleRequest($request);

        $profils = [];
        $message = null;
        /** @var Utilisateur $currentUser */
        $currentUser = $this->getUser();

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            // 1. Vérification de l'âge (Flash seulement si erreur de saisie)
            if ($data['ageMin'] && $data['ageMax'] && $data['ageMin'] > $data['ageMax']) {
                $this->addFlash('error', 'L\'âge minimum ne peut pas être supérieur à l\'âge maximum !');
                $profils = $profilRepository->search([], $currentUser);
            } else {
                $monProfil = $currentUser->getProfil();

                // 2. UTILISATION DE LA DISTANCE (Si possible)
                if ($monProfil && $monProfil->getLatitude() !== null && $monProfil->getLongitude() !== null) {
                    // C'EST CETTE LIGNE QUI CACHE BORDEAUX ET PARIS !
                    $profils = $profilRepository->searchWithDistance(
                        $data, 
                        $currentUser, 
                        $monProfil->getLatitude(), 
                        $monProfil->getLongitude()
                    );
                } else {
                    // Si ton profil n'a pas de position, on montre tout sans erreur
                    $profils = $profilRepository->search($data, $currentUser);
                }
            }
        } else {
            // CHARGEMENT INITIAL : On voit tout le monde
            $profils = $profilRepository->search([], $currentUser);
        }

        // 3. Filtrage des bloqués (Toujours en dernier)
        $blockedIds = $blocageRepository->findBlockedIdsByUser($currentUser);
        if (!empty($blockedIds)) {
            $profils = array_values(array_filter($profils, function ($profil) use ($blockedIds) {
                $utilisateur = $profil->getIdUtilisateur();
                return $utilisateur && !in_array($utilisateur->getId(), $blockedIds);
            }));
        }

        return $this->render('recherche/index.html.twig', [
            'form' => $form->createView(),
            'profils' => $profils,
            'aucunResultat' => $message
        ]);
    }
}