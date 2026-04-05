<?php

namespace App\Controller;

use App\Entity\AppNotification;
use App\Entity\Blocage;
use App\Entity\Matchs;
use App\Entity\PrefVisibilite;
use App\Entity\ResetPasswordRequest;
use App\Entity\Signalement;
use App\Entity\Utilisateur;
use App\Repository\SignalementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mime\Address;



#[Route('/admin/signalement')]
#[IsGranted('ROLE_MODERATOR')]
class AdminSignalementController extends AbstractController
{
    #[Route('/', name: 'app_admin_signalements')]
    public function index(SignalementRepository $repo): Response
    {
        $signalements = $repo->findBy([], ['dateCreation' => 'DESC']);

        return $this->render('admin_signalement/index.html.twig', [
            'signalements' => $signalements,
        ]);
    }

    #[Route('/{id}/traiter', name: 'app_admin_signalement_traiter', methods: ['POST'])]
    public function traiter(Signalement $signalement, Request $request, EntityManagerInterface $em, MailerInterface $mailer): Response {
        
        if ($signalement->getStatut() === 'traité') {
            $this->addFlash('warning', 'Ce signalement a déjà été traité.');
            return $this->redirectToRoute('app_admin_signalements');
        }

        $decision = $request->request->get('decision'); 
        $motif = $request->request->get('motifAdmin');
        $cible = $signalement->getCible();

        if ($decision === 'rien' && empty(trim($motif))) {
            $this->addFlash('error', 'Le motif est OBLIGATOIRE si vous classez sans suite.');
            return $this->redirectToRoute('app_admin_signalements');
        }

        if ($decision === 'bloquer' && $cible) {
            $this->supprimerUtilisateurBanni($cible, $em);
            $this->addFlash('success', "L'utilisateur a été supprimé définitivement.");
            return $this->redirectToRoute('app_admin_signalements');
        }

        $signalement->setDecisionModerateur($decision);
        $signalement->setMotifAdmin($motif);
        $signalement->setStatut('traité');

        if ($signalement->getAuteur()) {
            $emailAuteur = (new TemplatedEmail())
                ->from(new Address('no-reply-admin@MEETME.com', 'Équipe de Modération - MEETME'))
                ->to((string) $signalement->getAuteur()->getEmail())
                ->subject('Mise à jour de votre signalement')
                ->html('<p>Votre signalement a été traité. Décision : ' . strtoupper($decision) . '</p>');
            $mailer->send($emailAuteur);
        }
        if ($decision === 'avertir' && $signalement->getCible()) {
        $emailCible = (new TemplatedEmail())
            ->from(new Address('mno-reply-admin@MEETME.com', 'Équipe de Modération - MEETME'))
            ->to((string) $signalement->getCible()->getEmail())
            ->subject('Avertissement concernant votre compte')
            ->htmlTemplate('emails/avertissement.html.twig') 
            ->context([
                'user' => $signalement->getCible(),
                'motif' => $motif,
                'date' => new \DateTime(),
            ]);
        
        $mailer->send($emailCible);
        $this->addFlash('success', 'Avertissement envoyé par email à ' . $signalement->getCible()->getEmail());
    }

        $em->flush();
        $this->addFlash('success', 'Le signalement a été traité.');
        return $this->redirectToRoute('app_admin_signalements');
    }
    // Supprime toutes les données liées à un utilisateur banni pour éviter les erreurs de références dans les notifications et autes parties du site
    private function supprimerUtilisateurBanni(Utilisateur $utilisateur, EntityManagerInterface $em): void
    {
        $connection = $em->getConnection();
        $connection->beginTransaction();

        try {
            // récupération des matchs de l'utilisateur pour supprimer les notifications 
            $matchsUtilisateur = array_merge($em->getRepository(Matchs::class)->findBy(['userA_id' => $utilisateur]),$em->getRepository(Matchs::class)->findBy(['userB_id' => $utilisateur]));

            $liensNotificationsASupprimer = ['/profil/'.$utilisateur->getId()]; 

            foreach ($matchsUtilisateur as $match) {
                if ($match->getId() !== null) { // cas match déjà enregistré en base
                    $liensNotificationsASupprimer[] = '/messagerie/start/' . $match->getId();
                    $liensNotificationsASupprimer[] = '/chat/start/' . $match->getId();
                }

                $conversation = $match->getConversation();
                if ($conversation !== null && $conversation->getId() !== null) { // cas conversation déjà enregistrée en base
                    $liensNotificationsASupprimer[] = '/messagerie/' . $conversation->getId();
                    $liensNotificationsASupprimer[] = '/chat/' . $conversation->getId();
                }
            }

            foreach ($em->getRepository(Signalement::class)->findBy(['cible' => $utilisateur]) as $signalement) { // cas où l'utilisateur a été signalé par d'autres
                $em->remove($signalement);
            }

            foreach ($em->getRepository(Signalement::class)->findBy(['auteur' => $utilisateur]) as $signalement) { // cas où l'utilisateur a signalé d'autres personnes
                $em->remove($signalement);
            }

            foreach ($em->getRepository(AppNotification::class)->findBy(['user' => $utilisateur]) as $notification) { // cas où l'utilisateur a des notifications (
                $em->remove($notification);
            }
            // cas où d'autres utilisateurs ont des notifications pointant vers  l'utilisateur banni 
            foreach ($em->getRepository(AppNotification::class)->findAll() as $notification) {
                if ($this->notificationPointeVersRessourceSupprimee($notification, $liensNotificationsASupprimer)) {
                    $em->remove($notification);
                }
            }
            // suppression des autres données liées à l'utilisateur 
            foreach ($em->getRepository(ResetPasswordRequest::class)->findBy(['user' => $utilisateur]) as $request) {
                $em->remove($request);
            }

            foreach ($em->getRepository(PrefVisibilite::class)->findBy(['idUtilisateur' => $utilisateur]) as $preference) { 
                $em->remove($preference);
            }

            foreach ($em->getRepository(Blocage::class)->findBy(['bloqueurId' => $utilisateur]) as $blocage) {
                $em->remove($blocage);
            }

            foreach ($em->getRepository(Blocage::class)->findBy(['bloqueId' => $utilisateur]) as $blocage) {
                $em->remove($blocage);
            }

            foreach ($em->getRepository(Matchs::class)->findBy(['userA_id' => $utilisateur]) as $match) {
                $em->remove($match);
            }

            foreach ($em->getRepository(Matchs::class)->findBy(['userB_id' => $utilisateur]) as $match) {
                $em->remove($match);
            }

            $em->remove($utilisateur);
            $em->flush();
            $connection->commit();
        } catch (\Throwable $exception) {
            $connection->rollBack();
            throw $exception;
        }
    }

    // supprime les notifications pointant vers des ressources n'existant plus
    private function notificationPointeVersRessourceSupprimee(AppNotification $notification, array $suffixes): bool
    {
        $chemin = parse_url((string) $notification->getLien(), PHP_URL_PATH);
        $chemin = is_string($chemin) && $chemin !== '' ? $chemin : (string) $notification->getLien();
        // pour chaque suffixe de lien à supprimer on vérifie si le lien de la notification se termine par ce suffixe
        //  ex: /profil/67 ou /messagerie/start/456
        foreach ($suffixes as $suffixe) { 
            if (str_ends_with($chemin, $suffixe)) {
                return true;
            }
        }

        return false;
    }
}
