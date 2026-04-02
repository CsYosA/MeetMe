<?php

namespace App\Controller;

use App\Entity\AppNotification;
use App\Entity\Conversation; 
use App\Entity\Utilisateur;
use App\Repository\MatchsRepository; 
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\JsonResponse;

#[IsGranted('ROLE_USER')]
class NotificationController extends AbstractController
{
    #[Route('/notification/{id}/lire', name: 'app_notification_read')]
    public function read(AppNotification $notification, EntityManagerInterface $em, MatchsRepository $matchRepo): Response
    {
        $notification->setEstLu(true);
        $em->flush();

        $lien = $notification->getLien();
        $user = $this->getUser();
        $estUnMatch = str_contains($notification->getMessage(), 'matché'); // On détecte le type par le texte de la notif

        if (preg_match('#/(chat|match|start)/(\d+)#', $lien, $matches)) {
            $type = $matches[1];
            $idLie = (int)$matches[2];
            $match = null;

            if (($type === 'chat' || $type === 'messagerie') && !str_contains($lien, 'start')) {
                $conv = $em->getRepository(Conversation::class)->find($idLie);
                if ($conv) {
                    $match = $conv->getIdMatch();
                }
            } else {
                $match = $matchRepo->find($idLie);
            }

            if ($match) {
                $autrePersonne = ($match->getUserAId() === $user) ? $match->getUserBId() : $match->getUserAId();

                try {
                    if ($autrePersonne === null || $autrePersonne->getPseudo() === null) {
                        throw new \Doctrine\ORM\EntityNotFoundException();
                    }
                } catch (\Doctrine\ORM\EntityNotFoundException $e) {
                    if ($estUnMatch) {
                        $this->addFlash('warning', 'Ce match n\'est plus disponible car l\'utilisateur a quitté la plateforme.');
                    } else {
                        $this->addFlash('warning', 'Cette conversation n\'est plus disponible car l\'utilisateur a quitté la plateforme.');
                    }
                    return $this->redirectToRoute('app_home'); 
                }
            } else {
                $this->addFlash('warning', 'Cette interaction n\'est plus disponible.');
                return $this->redirectToRoute('app_home');
            }
        }

        return $this->redirect($lien);
    }

    #[Route('/api/notifications/unread-count', name: 'api_notifications_count')]
    public function getUnreadCount(): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof Utilisateur) {
            return new JsonResponse(['count' => 0, 'notifs' => []]);
        }

        $allNotifs = $user->getAppNotifications()->toArray();
        usort($allNotifs, fn($a, $b) => $b->getDateCreation() <=> $a->getDateCreation());

        $unreadCount = 0;
        $notifsData = [];
        foreach ($allNotifs as $notif) {
            try {
                if (!$notif->isEstLu()) $unreadCount++;
                
                if (count($notifsData) < 5) {
                    $notifsData[] = [
                        'id' => $notif->getId(),
                        'message' => $notif->getMessage(),
                        'date' => $notif->getDateCreation()->format('d/m/Y à H:i'),
                        'estLu' => $notif->isEstLu(),
                        'url' => $this->generateUrl('app_notification_read', ['id' => $notif->getId()])
                    ];
                }
            } catch (\Exception $e) { continue; }
        }

        return new JsonResponse(['count' => $unreadCount, 'notifs' => $notifsData]);
    }
}