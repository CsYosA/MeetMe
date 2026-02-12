<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Controller pour la validation des inscriptions par les modérateurs
 */
#[Route('/moderation')]
#[IsGranted('ROLE_MODERATOR')]
class ModerationController extends AbstractController
{
    #[Route('/inscriptions', name: 'app_moderation_inscriptions')]
    public function listeInscriptions(UtilisateurRepository $utilisateurRepository): Response
    {
        // Récupérer tous les utilisateurs non vérifiés (is_verified = 0)
        //  on ne filtre juste sur is_verified (pas de etatCompte)
        $inscriptionsEnAttente = $utilisateurRepository->findBy([
            'is_verified' => false
        ], ['id' => 'ASC']);

        return $this->render('moderation/inscriptions.html.twig', [
            'inscriptions' => $inscriptionsEnAttente,
        ]);
    }

    /**
     * Affiche le détail d'une inscription pour validation
     */
    #[Route('/inscriptions/{id}', name: 'app_moderation_inscription_detail', requirements: ['id' => '\d+'])]
    public function detailInscription(Utilisateur $utilisateur): Response
    {

        if ($utilisateur->isVerified()) {

            $this->addFlash('warning', 'Cette inscription a déjà été validée.');
            return $this->redirectToRoute('app_moderation_inscriptions');
        }

        return $this->render('moderation/inscription_detail.html.twig', [
            'utilisateur' => $utilisateur,



        ]);
    }

    /**
     * Valide une inscription : is_verified = 1
     */
    #[Route('/inscriptions/{id}/valider', name: 'app_moderation_valider', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function validerInscription(

        Utilisateur $utilisateur,
        EntityManagerInterface $entityManager,
        Request $request

    ): Response {
        // Vérifier le token CSRF pour la sécurité
        if (!$this->isCsrfTokenValid('valider' . $utilisateur->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Token de sécurité invalide.');
            return $this->redirectToRoute('app_moderation_inscription_detail', ['id' => $utilisateur->getId()]);
        }

        if ($utilisateur->isVerified()) {


            $this->addFlash('warning', 'Cette inscription a déjà été validée.');
            return $this->redirectToRoute('app_moderation_inscriptions');
        }

        $utilisateur->setIsVerified(true);

        $entityManager->flush();

        // Message de confirmation
        $this->addFlash('success', sprintf(
            'L\'inscription de %s (%s) a été validée avec succès. L\'utilisateur peut maintenant se connecter.',
            $utilisateur->getPseudo(),
            $utilisateur->getEmail()

        ));

        // TODO: Envoyer un email de confirmation (MAILER_DSN à configurer)

        return $this->redirectToRoute('app_moderation_inscriptions');
    }

    /**
     * Refuse une inscription : supprime l'utilisateur de la base
     */
    #[Route('/inscriptions/{id}/refuser', name: 'app_moderation_refuser', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function refuserInscription(

        Utilisateur $utilisateur,
        EntityManagerInterface $entityManager,
        Request $request
    ): Response {
        // Vérifier le token CSRF
        if (!$this->isCsrfTokenValid('refuser' . $utilisateur->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Token de sécurité invalide.');
            return $this->redirectToRoute('app_moderation_inscription_detail', ['id' => $utilisateur->getId()]);

        }

        // Récupérer le motif (obligatoire selon le cahier des charges)
        $motif = $request->request->get('motif');
        if (empty(trim($motif))) {
            $this->addFlash('danger', 'Le motif du refus est obligatoire.');
            return $this->redirectToRoute('app_moderation_inscription_detail', ['id' => $utilisateur->getId()]);

        }

        if ($utilisateur->isVerified()) {

            $this->addFlash('warning', 'Cette inscription a déjà été validée.');
            return $this->redirectToRoute('app_moderation_inscriptions');
        }

        // Sauvegarder les infos avant suppression pour le message
        $pseudo = $utilisateur->getPseudo();
        $email = $utilisateur->getEmail();

        // AMÉLIORATION possible : Supprimer aussi le fichier d'identité je dois le faire plutard ne oublie pas !!!!!!!
        // $pieceIdentitePath = $utilisateur->getPieceIdentitePath();
        // if ($pieceIdentitePath) {
        //     $fullPath = $this->getParameter('kernel.project_dir') . '/public' . $pieceIdentitePath;
        //     if (file_exists($fullPath)) {
        //         unlink($fullPath);
        //     }
        // }


        $entityManager->remove($utilisateur);
        $entityManager->flush();

        $this->addFlash('success', sprintf(
            'L\'inscription de %s (%s) a été refusée et supprimée. Motif : "%s"',
            $pseudo,
            $email,
            $motif
        ));



        return $this->redirectToRoute('app_moderation_inscriptions');
    }
}
