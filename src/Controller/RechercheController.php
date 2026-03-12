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

            if ($data['ageMin'] && $data['ageMax'] && $data['ageMin'] > $data['ageMax']) {
                $this->addFlash('error', 'L\'âge minimum ne peut pas être supérieur à l\'âge maximum !');
            } else {
                $blockedIds = $blocageRepository->findBlockedIdsByUser($currentUser);

                $monProfil = $currentUser->getProfil();

                if ($monProfil && $monProfil->getLatitude() !== null && $monProfil->getLongitude() !== null) {
                    $profils = $profilRepository->searchWithDistance(
                        $data,
                        $currentUser,
                        $monProfil->getLatitude(),
                        $monProfil->getLongitude()
                    );
                } else {
                    $this->addFlash('warning', 'Complétez votre profil avec votre ville pour filtrer par distance.');
                    $profils = $profilRepository->search($data, $currentUser);
                }

                if (!empty($blockedIds)) {
                    $profils = array_values(array_filter($profils, function ($profil) use ($blockedIds) {
                        $utilisateur = $profil->getIdUtilisateur();
                        return $utilisateur && !in_array($utilisateur->getId(), $blockedIds);
                    }));
                }

                if (empty($profils)) {
                    $message = "Aucun profil ne correspond à vos critères dans ce périmètre.";
                }
            }
        }

        return $this->render('recherche/index.html.twig', [
            'form' => $form->createView(),
            'profils' => $profils,
            'aucunResultat' => $message
        ]);
    }
}