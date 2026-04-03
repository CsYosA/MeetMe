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
use App\Repository\PrefVisibiliteRepository;

class RechercheController extends AbstractController
{
    #[IsGranted('ROLE_USER')]
    #[Route('/recherche', name: 'app_recherche')]
    public function index(
        Request $request,
        ProfilRepository $profilRepository,
        BlocageRepository $blocageRepository,
        PrefVisibiliteRepository $prefVisibiliteRepository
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

        // 3. Filtrage des bloqués
        $blockedIds = $blocageRepository->findBlockedIdsByUser($currentUser);
        if (!empty($blockedIds)) {
            $profils = array_values(array_filter($profils, function ($profil) use ($blockedIds) {
                $utilisateur = $profil->getIdUtilisateur();
                return $utilisateur && !in_array($utilisateur->getId(), $blockedIds);
            }));
        }

        // 4. Filtrage selon les préférences de visibilité
        $profils = array_values(array_filter($profils, function ($profil) use ($currentUser, $prefVisibiliteRepository) {
            $utilisateur = $profil->getIdUtilisateur();
            if (!$utilisateur) {
                return false;
            }
            $preferences = $prefVisibiliteRepository->findByUtilisateur($utilisateur);
            if (!$preferences) {
                return true; // Pas de préférences = visible par tous
            }

            $monProfil = $currentUser->getProfil();
            $monAge = $monProfil?->getAge();
            $monGenre = $monProfil?->getGenre();

            if ($monAge !== null) {
                if ($preferences->getAgeMinVisible() !== null && $monAge < $preferences->getAgeMinVisible()) {
                    return false;
                }
                if ($preferences->getAgeMaxVisible() !== null && $monAge > $preferences->getAgeMaxVisible()) {
                    return false;
                }
            }

            $genreAttendu = $preferences->getGenreVisible();
            if ($genreAttendu && strtolower($genreAttendu) !== 'tous') {
                if (!$monGenre || strcasecmp($monGenre, $genreAttendu) !== 0) {
                    return false;
                }
            }

            return true;
        }));
        // 5. Filtrage selon MES préférences de recherche (qui je veux voir)
        $monProfil2 = $currentUser->getProfil();
        $mesPreferences = $prefVisibiliteRepository->findByUtilisateur($currentUser);

        if ($mesPreferences) {
            $profils = array_values(array_filter($profils, function ($profil) use ($mesPreferences, $monProfil2) {
                $ageCible = $profil->getAge();
                $genreCible = $profil->getGenre();

                if ($ageCible !== null) {
                    if ($mesPreferences->getAgeMinRecherche() !== null && $ageCible < $mesPreferences->getAgeMinRecherche()) {
                        return false;
                    }
                    if ($mesPreferences->getAgeMaxRecherche() !== null && $ageCible > $mesPreferences->getAgeMaxRecherche()) {
                        return false;
                    }
                }

                $genreAttendu = $mesPreferences->getGenreRecherche();
                if ($genreAttendu && strtolower($genreAttendu) !== 'tous') {
                    if (!$genreCible || strcasecmp($genreCible, $genreAttendu) !== 0) {
                        return false;
                    }
                }

                if ($mesPreferences->getDistanceMax() !== null && $monProfil2) {
                    $latMoi = $monProfil2->getLatitude();
                    $lonMoi = $monProfil2->getLongitude();
                    $latCible = $profil->getLatitude();
                    $lonCible = $profil->getLongitude();

                    if ($latMoi && $lonMoi && $latCible && $lonCible) {
                        $rayonTerre = 6371;
                        $dLat = deg2rad($latCible - $latMoi);
                        $dLon = deg2rad($lonCible - $lonMoi);
                        $a = sin($dLat/2) * sin($dLat/2) +
                            cos(deg2rad($latMoi)) * cos(deg2rad($latCible)) *
                            sin($dLon/2) * sin($dLon/2);
                        $distance = $rayonTerre * 2 * atan2(sqrt($a), sqrt(1-$a));

                        if ($distance > $mesPreferences->getDistanceMax()) {
                            return false;
                        }
                    }
                }

                return true;
            }));
        }


        return $this->render('recherche/index.html.twig', [
            'form' => $form->createView(),
            'profils' => $profils,
            'aucunResultat' => $message
        ]);
    }
}
