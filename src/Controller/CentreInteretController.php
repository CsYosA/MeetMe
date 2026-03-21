<?php

namespace App\Controller;

use App\Entity\CentreInteret;
use App\Repository\CentreInteretRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[Route('/profil/centres-interet', name: 'app_centre_interet_')]
class CentreInteretController extends AbstractController
{
    #[Route('', name: 'index')]
    public function index(): Response
    {
        /** @var \App\Entity\Utilisateur $user */
        $user = $this->getUser();
        $profil = $user->getProfil();

        if (!$profil) {
            $this->addFlash('warning', 'Créez votre profil avant de gérer vos centres d\'intérêt.');
            return $this->redirectToRoute('app_profil_edit');

        }

        return $this->render('centre_interet/gerer.html.twig', [
            'profil' => $profil,
            'centres' => $profil->getCentreInterets(),

        ]);
    }

    #[Route('/ajouter', name: 'ajouter', methods: ['POST'])]
    public function ajouter(

        Request $request,
        EntityManagerInterface $em,
        CentreInteretRepository $centreRepo
        
    ): Response {

        /** @var \App\Entity\Utilisateur $user */
        $user = $this->getUser();
        $profil = $user->getProfil();

        if (!$profil) {
            $this->addFlash('warning', 'Créez votre profil avant de gérer vos centres d\'intérêt.');
            return $this->redirectToRoute('app_profil_edit');
        }

        $libelle = trim($request->request->get('libelle', ''));

        if (empty($libelle)) {
            $this->addFlash('danger', 'Veuillez saisir un texte valide.');
            return $this->redirectToRoute('app_centre_interet_index');
        }

        if (strlen($libelle) > 30) {
            $this->addFlash('danger', 'Le centre d\'intérêt ne doit pas dépasser 30 caractères.');
            return $this->redirectToRoute('app_centre_interet_index');
        }

        if (!preg_match('/^[\p{L}\p{N}\s\-]+$/u', $libelle)) {
            $this->addFlash('danger', 'Le texte contient des caractères invalides.');
            return $this->redirectToRoute('app_centre_interet_index');
        }

        foreach ($profil->getCentreInterets() as $c) {
            if (strtolower($c->getLibelle()) === strtolower($libelle)) {
                $this->addFlash('warning', 'Ce centre d\'intérêt existe déjà dans votre profil.');
                return $this->redirectToRoute('app_centre_interet_index');

            }

        }

        $centre = $centreRepo->findOneBy(['libelle' => $libelle]);

        if (!$centre) {
            $centre = new CentreInteret();
            $centre->setLibelle($libelle);
            $centre->setIdCentre(rand(1, 999999));
            $em->persist($centre);
        }

        $profil->addCentreInteret($centre);
        $em->flush();

        $this->addFlash('success', 'Centre d\'intérêt ajouté.');
        return $this->redirectToRoute('app_centre_interet_index');
    }

    #[Route('/modifier/{id}', name: 'modifier', methods: ['POST'])]
    public function modifier(
        CentreInteret $centre,
        Request $request,
        EntityManagerInterface $em,
        CentreInteretRepository $centreRepo
    ): Response {
        /** @var \App\Entity\Utilisateur $user */
        $user = $this->getUser();
        $profil = $user->getProfil();

        if (!$profil) {
            $this->addFlash('warning', 'Profil introuvable.');
            return $this->redirectToRoute('app_profil_edit');
        }

        if (!$profil->getCentreInterets()->contains($centre)) {
            throw $this->createAccessDeniedException('Action non autorisée.');
        }

        $libelle = trim($request->request->get('libelle', ''));

        if (empty($libelle)) {
            $this->addFlash('danger', 'Veuillez saisir un texte valide.');
            return $this->redirectToRoute('app_centre_interet_index');
        }

        if (strlen($libelle) > 30) {
            $this->addFlash('danger', 'Le centre d\'intérêt ne doit pas dépasser 30 caractères.');
            return $this->redirectToRoute('app_centre_interet_index');
        }

        if (!preg_match('/^[\p{L}\p{N}\s\-]+$/u', $libelle)) {
            $this->addFlash('danger', 'Le texte contient des caractères invalides.');
            return $this->redirectToRoute('app_centre_interet_index');
        }

        foreach ($profil->getCentreInterets() as $c) {
            if ($c->getId() !== $centre->getId() && strtolower($c->getLibelle()) === strtolower($libelle)) {
                $this->addFlash('warning', 'Ce centre d\'intérêt existe déjà dans votre profil.');
                return $this->redirectToRoute('app_centre_interet_index');
            }
        }

        $profil->removeCentreInteret($centre);

        $nouveauCentre = $centreRepo->findOneBy(['libelle' => $libelle]);

        if (!$nouveauCentre) {
            $nouveauCentre = new CentreInteret();
            $nouveauCentre->setLibelle($libelle);
            $nouveauCentre->setIdCentre(rand(1, 999999));
            $em->persist($nouveauCentre);
        }

        $profil->addCentreInteret($nouveauCentre);
        $em->flush();

        $this->addFlash('success', 'Centre d\'intérêt modifié.');
        return $this->redirectToRoute('app_centre_interet_index');
    }

    #[Route('/supprimer/{id}', name: 'supprimer', methods: ['POST'])]
    public function supprimer(
        CentreInteret $centre,
        EntityManagerInterface $em
    ): Response {
        /** @var \App\Entity\Utilisateur $user */
        $user = $this->getUser();
        $profil = $user->getProfil();

        if (!$profil) {
            $this->addFlash('warning', 'Profil introuvable.');
            return $this->redirectToRoute('app_profil_edit');
        }

        if (!$profil->getCentreInterets()->contains($centre)) {
            throw $this->createAccessDeniedException('Vous ne pouvez pas supprimer ce centre d\'intérêt.');
        }

        $profil->removeCentreInteret($centre);
        $em->flush();

        $this->addFlash('success', 'Centre d\'intérêt supprimé.');
        return $this->redirectToRoute('app_centre_interet_index');
    }




}
