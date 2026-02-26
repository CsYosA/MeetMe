<?php
namespace App\Controller;

use App\Form\SearchProfilType;
use App\Repository\ProfilRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
class RechercheController extends AbstractController
{
    #[Route('/recherche', name: 'app_recherche')]
    public function index(Request $request, ProfilRepository $profilRepository): Response
    {
        $form = $this->createForm(SearchProfilType::class);
        $form->handleRequest($request);

        $profils = [];
        $message = null;

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            if ($data['ageMin'] && $data['ageMax'] && $data['ageMin'] > $data['ageMax']) {
                $this->addFlash('error', 'Valeurs invalides, veuillez corriger votre saisie (Âge min > Âge max).');
            } else {
                $profils = $profilRepository->search($data);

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