<?php
namespace App\Controller;

use App\Form\SearchProfilType;
use App\Repository\BlocageRepository;
use App\Repository\ProfilRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route; 
class RechercheController extends AbstractController
{
    #[Route('/recherche', name: 'app_recherche')]

public function index(
    Request $request,
    ProfilRepository $profilRepository,
    BlocageRepository $blocageRepository
): Response
{
    $form = $this->createForm(SearchProfilType::class);
    $form->handleRequest($request);

    $profils = []; 
    $message = null;
    $currentUser = $this->getUser();
    $blockedIds = [];

    if ($currentUser instanceof \App\Entity\Utilisateur) {
        $blockedIds = $blocageRepository->findBlockedIdsByUser($currentUser);
    }

    if ($form->isSubmitted() && $form->isValid()) {
        $data = $form->getData();

        if ($data['ageMin'] && $data['ageMax'] && $data['ageMin'] > $data['ageMax']) {
            $this->addFlash('error', 'Âge min > Âge max !');
        } else {
            $profils = $profilRepository->search($data, $currentUser);
            if ($blockedIds !== []) {
                $profils = array_values(array_filter($profils, static function ($profil) use ($blockedIds): bool {
                    $utilisateur = $profil->getIdUtilisateur();
                    if (!$utilisateur) {
                        return false;
                    }

                    return !in_array($utilisateur->getId(), $blockedIds, true);
                }));
            }

            if (empty($profils)) {
                $message = "Aucun profil ne correspond à vos critères.";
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