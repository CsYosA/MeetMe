<?php

namespace App\Controller;

use App\Entity\Blocage;
use App\Entity\Utilisateur;
use App\Repository\BlocageRepository;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class BlocageController extends AbstractController
{
    #[Route('/blocage/{id}', name: 'app_blocage_create', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function create(int $id,Request $request,UtilisateurRepository $utilisateurRepository,BlocageRepository $blocageRepository,EntityManagerInterface $entityManager) {
        $currentUser = $this->getUser();
        if (!$currentUser instanceof Utilisateur) { // SI utilisateur pas connecté on l'empêche d'accéder à la route et on le redirige vers la page de connexion    
            throw $this->createAccessDeniedException();
        }

        

        $cible = $utilisateurRepository->find($id);
        if (!$cible instanceof Utilisateur) { // cas utilisateur cible introuvable
            $this->addFlash('warning', 'Utilisateur introuvable.');
            return $this->redirectBack($request);
        }

        if ($currentUser->getId() === $cible->getId()) { // cas où l'utilisateur essaie de se bloquer lui meme 
            $this->addFlash('warning', 'Vous ne pouvez pas vous bloquer vous-même.');
            return $this->redirectBack($request);
        }

        if ($blocageRepository->findActiveByPair($currentUser, $cible)) { // cas où le blocage existe déjà
            $this->addFlash('info', 'Cet utilisateur est déjà bloqué.');
            return $this->redirectBack($request);
        }

        $blocage = new Blocage();
        $blocage->setIdBlocage(random_int(1, 999999999));
        $blocage->setBloqueurId($currentUser);
        $blocage->setBloqueId($cible);
        $blocage->setActif(true);
        $blocage->setDateBlocage(new \DateTime());

        $entityManager->persist($blocage);
        $entityManager->flush();

        $this->addFlash('success', sprintf('Vous avez bloqué %s.', $cible->getPseudo()));

        return $this->redirectToRoute('app_discover');
    }

    #[Route('/blocage/{id}/retirer', name: 'app_blocage_remove', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function remove(int $id,Request $request,UtilisateurRepository $utilisateurRepository,BlocageRepository $blocageRepository,EntityManagerInterface $entityManager) {
        $currentUser = $this->getUser();
        if (!$currentUser instanceof Utilisateur) {
            throw $this->createAccessDeniedException();
        }

       
        $targetUser = $utilisateurRepository->find($id);
        if (!$targetUser instanceof Utilisateur) { // cas utilisateur cible introuvable
            $this->addFlash('warning', 'Utilisateur introuvable.');
            return $this->redirectToRoute('app_parametres_blocages');
        }

        $blocage = $blocageRepository->findActiveByPair($currentUser, $targetUser);
        if (!$blocage instanceof Blocage) { // cas utilisateur pas bloqué 
            $this->addFlash('info', 'Cet utilisateur n\'est pas dans votre liste de blocage.');
            return $this->redirectToRoute('app_parametres_blocages');
        }

        $entityManager->remove($blocage);
        $entityManager->flush();

        $this->addFlash('success', sprintf('Vous avez débloqué %s.', $targetUser->getPseudo()));

        return $this->redirectToRoute('app_parametres_blocages');
    }

    #[Route('/parametres/blocages', name: 'app_parametres_blocages', methods: ['GET'])]
    public function list(BlocageRepository $blocageRepository) { 
        $currentUser = $this->getUser();
        if (!$currentUser instanceof Utilisateur) {
            throw $this->createAccessDeniedException();
        }

        $blocages = $blocageRepository->findBlockedUsersByBlocker($currentUser);

        return $this->render('parametres/blocages.html.twig', [
            'blocages' => $blocages,
        ]);
    }
    /**
     * Redirige l'utilisateur vers la page précédente ou vers accueil 
     */
    private function redirectBack(Request $request) {
        $source = $request->headers->get('referer');
        if (is_string($source) && $source !== '') {
            return $this->redirect($source);
        }

        return $this->redirectToRoute('app_discover');
    }
}

