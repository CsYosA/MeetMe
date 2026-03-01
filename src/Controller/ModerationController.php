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
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mime\Address;

#[Route('/moderation')]
#[IsGranted('ROLE_MODERATOR')]
class ModerationController extends AbstractController
{
    #[Route('', name: 'app_moderation_home')]
    public function index(): Response
    {
        return $this->render('moderation/index.html.twig');
    }

    /**
     * Liste des inscriptions en attente de validation
     */
    #[Route('/inscriptions', name: 'app_moderation_inscriptions')]
    public function listeInscriptions(UtilisateurRepository $utilisateurRepository): Response
    {
        // On récupère les utilisateurs non vérifiés (en attente ou demande complément)
        $qb = $utilisateurRepository->createQueryBuilder('u');
        $inscriptionsEnAttente = $qb
            ->andWhere('u.is_verified = 0')
            ->andWhere('(u.etatCompte IS NULL OR u.etatCompte IN (:etats))')
            ->setParameter('etats', ['EN_ATTENTE_VERIF', 'DEMANDE_COMPLEMENT'])
            ->orderBy('u.id', 'ASC')
            ->getQuery()
            ->getResult();

        return $this->render('moderation/inscriptions.html.twig', [
            'inscriptions' => $inscriptionsEnAttente,
        ]);

    }

    /**
     * Détail d'une inscription
     */
    #[Route('/inscriptions/{id}', name: 'app_moderation_inscription_detail', requirements: ['id' => '\d+'])]
    public function detailInscription(Utilisateur $utilisateur): Response
    {
        // Avertissement si le dossier a déjà été traité
        if ($utilisateur->getEtatCompte() === 'ACTIF') {
            $this->addFlash('warning', 'Ce dossier a déjà été validé.');
        }
        if ($utilisateur->getEtatCompte() === 'DESACTIVE') {
            $this->addFlash('warning', 'Ce dossier a été refusé.');
        }

        return $this->render('moderation/inscription_detail.html.twig', [
            'utilisateur' => $utilisateur,
        ]);
    }

    /**
     * Valider une inscription
     */
    #[Route('/inscriptions/{id}/valider', name: 'app_moderation_valider', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function validerInscription(
        Utilisateur $utilisateur,
        EntityManagerInterface $entityManager,
        Request $request,
        MailerInterface $mailer
    ): Response {
        // Vérification CSRF
        if (!$this->isCsrfTokenValid('valider' . $utilisateur->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Token de sécurité invalide.');
            return $this->redirectToRoute('app_moderation_inscription_detail', ['id' => $utilisateur->getId()]);
        }

        // Vérifier que ce n'est pas déjà validé
        if ($utilisateur->isVerified()) {
            $this->addFlash('warning', 'Cette inscription a déjà été validée.');
            return $this->redirectToRoute('app_moderation_inscriptions');
        }

        // Activer le compte
        $utilisateur->setIsVerified(true);
        $utilisateur->setEtatCompte('ACTIF');

        $this->supprimerCarteIdentite($utilisateur);
        // Enregistrer qui/quand/motif
        $this->enregistrerDecision($utilisateur, null);

        $entityManager->flush();

        // Envoyer l'email de validation
        $this->envoyerEmail(
            $mailer,
            $utilisateur,
            'Résultat de votre inscription',
            'emails/inscription_decision.html.twig',
            ['action' => 'valider', 'motif' => null]
        );

        $this->addFlash('success', sprintf(
            'L\'inscription de %s a été validée. L\'utilisateur peut maintenant se connecter.',
            $utilisateur->getPseudo()
        ));

        return $this->redirectToRoute('app_moderation_inscriptions');
    }

    /**
     * Refuser une inscription
     */
    #[Route('/inscriptions/{id}/refuser', name: 'app_moderation_refuser', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function refuserInscription(
        Utilisateur $utilisateur,
        EntityManagerInterface $entityManager,
        Request $request,
        MailerInterface $mailer
    ): Response {
        // Vérification CSRF
        if (!$this->isCsrfTokenValid('refuser' . $utilisateur->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Token de sécurité invalide.');
            return $this->redirectToRoute('app_moderation_inscription_detail', ['id' => $utilisateur->getId()]);
        }

        // Vérifier que le motif est bien renseigné
        $motif = $request->request->get('motif');
        if (empty(trim($motif))) {
            $this->addFlash('danger', 'Le motif du refus est obligatoire.');
            return $this->redirectToRoute('app_moderation_inscription_detail', ['id' => $utilisateur->getId()]);
        }

        $pseudo = $utilisateur->getPseudo();
        $email = $utilisateur->getEmail();

        // Désactiver le compte (pas supprimer, pour garder l'historique)
        $utilisateur->setEtatCompte('DESACTIVE');
        $utilisateur->setIsVerified(false);
        $this->supprimerCarteIdentite($utilisateur);
        // Enregistrer qui/quand/motif
        $this->enregistrerDecision($utilisateur, $motif);

        $entityManager->flush();

        // Envoyer l'email de refus
        $this->envoyerEmail(
            $mailer,
            $utilisateur,
            'Résultat de votre inscription',
            'emails/inscription_decision.html.twig',
            ['action' => 'refuser', 'motif' => $motif]
        );

        $this->addFlash('success', sprintf(
            'L\'inscription de %s a été refusée. Motif : "%s"',
            $pseudo,
            $motif
        ));

        return $this->redirectToRoute('app_moderation_inscriptions');
    }

    /**
     * Demander un complément de document
     */
    #[Route('/inscriptions/{id}/complement', name: 'app_moderation_complement', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function demanderComplement(
        Utilisateur $utilisateur,
        EntityManagerInterface $entityManager,
        Request $request,
        MailerInterface $mailer
    ): Response {
        // Vérification CSRF
        if (!$this->isCsrfTokenValid('complement' . $utilisateur->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Token de sécurité invalide.');
            return $this->redirectToRoute('app_moderation_inscription_detail', ['id' => $utilisateur->getId()]);
        }

        // Vérifier que le motif est bien renseigné
        $motif = $request->request->get('motif');
        if (empty(trim($motif))) {
            $this->addFlash('danger', 'Le motif de la demande de complément est obligatoire.');
            return $this->redirectToRoute('app_moderation_inscription_detail', ['id' => $utilisateur->getId()]);
        }

        // Mettre le compte en état "demande complément"
        $utilisateur->setEtatCompte('DEMANDE_COMPLEMENT');
        $utilisateur->setIsVerified(false);

        // Enregistrer qui/quand/motif
        $this->enregistrerDecision($utilisateur, $motif);

        $entityManager->flush();

        // Envoyer l'email de demande
        $this->envoyerEmail(
            $mailer,
            $utilisateur,
            'Action requise pour votre inscription',
            'emails/inscription_decision.html.twig',
            ['action' => 'complement', 'motif' => $motif]
        );

        $this->addFlash('success', 'Demande de complément envoyée à l\'utilisateur.');

        return $this->redirectToRoute('app_moderation_inscriptions');
    }

    /**
     * Historique des inscriptions traitées
     */
    #[Route('/inscriptions/historique', name: 'app_moderation_inscriptions_historique')]
    public function historique(UtilisateurRepository $utilisateurRepository): Response
    {
        // Récupérer les dossiers traités (validés ou refusés)
        $qb = $utilisateurRepository->createQueryBuilder('u');
        $inscriptions = $qb
            ->andWhere('u.etatCompte IN (:etats)')
            ->setParameter('etats', ['ACTIF', 'DESACTIVE'])
            ->orderBy('u.inscriptionDecisionAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $this->render('moderation/inscriptions_historique.html.twig', [
            'inscriptions' => $inscriptions,
        ]);
    }

    /**
     * Enregistre qui a pris la décision, quand, et pourquoi
     */
    private function enregistrerDecision(Utilisateur $utilisateur, ?string $motif): void
    {
        $moderateur = $this->getUser();
        $email = $moderateur instanceof Utilisateur ? $moderateur->getEmail() : 'Modérateur';

        $utilisateur->setInscriptionDecisionAt(new \DateTimeImmutable());
        $utilisateur->setInscriptionDecisionBy($email);
        $utilisateur->setInscriptionMotif($motif);
    }
    private function supprimerCarteIdentite(Utilisateur $utilisateur): void{
        $chemin = $utilisateur->getPieceIdentitePath();
        $fichier = $this->getParameter('kernel.project_dir') . '/public/' . $chemin;
        if (file_exists($fichier)) {
            unlink($fichier);
        }
        $utilisateur->setPieceIdentitePath(null);
    }

    /**
     * Envoie un email à l'utilisateur
     */
    private function envoyerEmail(
        MailerInterface $mailer,
        Utilisateur $utilisateur,
        string $sujet,
        string $template,
        array $contexte
    ): void {
        try {
            $email = (new TemplatedEmail())
                ->from(new Address('noreply@app-rencontre.com', 'App Rencontre'))
                ->to($utilisateur->getEmail())
                ->subject($sujet)
                ->htmlTemplate($template)
                ->context(array_merge($contexte, [
                    'pseudo' => $utilisateur->getPseudo(),
                ]));

            $mailer->send($email);
        } catch (\Exception $e) {
            // Si l'email ne part pas, on continue quand même
            $this->addFlash('info', 'Email non envoyé (configuration MAILER_DSN à vérifier).');
        }











    }
}
