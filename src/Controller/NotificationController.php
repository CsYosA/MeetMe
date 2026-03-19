<?php

namespace App\Controller;

use App\Entity\AppNotification;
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
    public function read(AppNotification $notification, EntityManagerInterface $em, Request $request): Response
    {
        // 1. On vérifie que la notification t'appartient bien 
        if ($notification->getUser() === $this->getUser()) {
            
            // 2. On change le statut en "Lu" (true)
            $notification->setEstLu(true);
            
            // 3. On sauvegarde la modification dans la base de données
            $em->flush();
        }

        // 4. On te redirige ENFIN vers le vrai lien (le profil ou le chat)
        $lien = $notification->getLien();
        $baseUrl = rtrim($request->getBaseUrl(), '/');

        if (str_starts_with($lien, '/chat/start/')) {
            $lien = '/messagerie/start/' . substr($lien, strlen('/chat/start/'));
        } elseif (str_starts_with($lien, '/chat/')) {
            $lien = '/messagerie/' . substr($lien, strlen('/chat/'));
        }

        if ('' !== $baseUrl && str_starts_with($lien, '/')&& !str_starts_with($lien, $baseUrl . '/')) {
            $lien = $baseUrl . $lien;
        }

        return $this->redirect($lien);
    }


    #[Route('/api/notifications/unread-count', name: 'api_notifications_count')]
    public function getUnreadCount(): JsonResponse
    {
        $user = $this->getUser();
        
        if (!$user) {
            return new JsonResponse(['count' => 0, 'notifs' => []]);
        }

        // On récupère toutes les notifs et on les trie de la plus récente à la plus ancienne
        $allNotifs = $user->getAppNotifications()->toArray();
        usort($allNotifs, fn($a, $b) => $b->getDateCreation() <=> $a->getDateCreation());

        $unreadCount = 0;
        $notifsData = [];
        $countList = 0;

        foreach ($allNotifs as $notif) {
            if (!$notif->isEstLu()) {
                $unreadCount++;
            }
            
            // On prépare les données des 5 dernières notifications pour le JavaScript
            if ($countList < 5) {
                $notifsData[] = [
                    'id' => $notif->getId(),
                    'message' => $notif->getMessage(),
                    'date' => $notif->getDateCreation()->format('d/m/Y à H:i'),
                    'estLu' => $notif->isEstLu(),
                    'url' => $this->generateUrl('app_notification_read', ['id' => $notif->getId()])
                ];
                $countList++;
            }
        }

        return new JsonResponse([
            'count' => $unreadCount,
            'notifs' => $notifsData 
        ]);
    }
}
