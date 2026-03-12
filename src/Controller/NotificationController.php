<?php

namespace App\Controller;

use App\Entity\AppNotification;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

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
}
