<?php

namespace App\Controller;

use App\Entity\Conversation;
use App\Entity\Message;
use App\Entity\Matchs;
use App\Repository\BlocageRepository;
use App\Repository\MatchsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

use App\Entity\AppNotification;
use App\Entity\Utilisateur;
use App\Service\NotificationService;

#[Route('/chat')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
class ChatController extends AbstractController
{
    #[Route('', name: 'app_messagerie', methods: ['GET'])]
    public function index(MatchsRepository $matchRepo, BlocageRepository $blocageRepository): Response
    {
        $user = $this->getUser();
        if (!$user instanceof Utilisateur) {
            throw $this->createAccessDeniedException();
        }

        $matchsA = $matchRepo->findBy(['userA_id' => $user]);
        $matchsB = $matchRepo->findBy(['userB_id' => $user]);
        $tousMesMatchs = array_values(array_filter(array_merge($matchsA, $matchsB), function (Matchs $match) use ($user, $blocageRepository): bool {
            $autrePersonne = $match->getUserAId() === $user ? $match->getUserBId() : $match->getUserAId();

            return $autrePersonne instanceof Utilisateur && !$blocageRepository->isBlockedEitherWay($user, $autrePersonne);
        }));

        usort($tousMesMatchs, static function (Matchs $a, Matchs $b): int {
            return $b->getDateMatch() <=> $a->getDateMatch();
        });

        return $this->render('chat/index.html.twig', [
            'matchs' => $tousMesMatchs,
        ]);
    }

    
    #[Route('/start/{id}', name: 'app_chat_start')]
    public function startChat(int $id, EntityManagerInterface $em, BlocageRepository $blocageRepository): Response
    {
        $user = $this->getUser();
        if (!$user instanceof Utilisateur) {
            throw $this->createAccessDeniedException();
        }

        //On récupère le match via son ID
        $match = $em->getRepository(\App\Entity\Matchs::class)->find($id);

        if (!$match) {
            throw $this->createNotFoundException('Match introuvable.');
        }

        //Sécurité : Vérifier que l'utilisateur fait bien partie de ce match
        if ($match->getUserAId() !== $user && $match->getUserBId() !== $user) {
            throw $this->createAccessDeniedException('Vous n\'êtes pas autorisé à accéder à ce tchat.');
        }

        $autrePersonne = $match->getUserAId() === $user ? $match->getUserBId() : $match->getUserAId();
        if ($autrePersonne instanceof Utilisateur && $blocageRepository->isBlockedEitherWay($user, $autrePersonne)) {
            return $this->redirectToRoute('app_messagerie');
        }

        //On cherche s'il y a déjà une conversation associée à ce match
        $conversation = $em->getRepository(Conversation::class)->findOneBy(['idMatch' => $match]);

        // Si c'est le tout premier clic sur "Discuter", on crée la conversation !
        if (!$conversation) {
            $conversation = new Conversation();
            $conversation->setIdMatch($match);
            
            $conversation->setIdConversation(random_int(1, 999999)); 
            
            $em->persist($conversation);
            $em->flush();
        }

        //On redirige vers la page de tchat avec le bon ID de conversation !
        return $this->redirectToRoute('app_chat_show', ['id' => $conversation->getId()]);
    }

    #[Route('/{id}', name: 'app_chat_show', methods: ['GET', 'POST'])]
    public function show(Conversation $conversation, Request $request, EntityManagerInterface $em, NotificationService $notifService, BlocageRepository $blocageRepository): Response
    {
        $user = $this->getUser();
        if (!$user instanceof Utilisateur) {
            throw $this->createAccessDeniedException();
        }

        $match = $conversation->getIdMatch();

        if ($match->getUserAId() !== $user && $match->getUserBId() !== $user) {
            throw $this->createAccessDeniedException('Vous n\'avez pas l\'autorisation de voir cette conversation.');
        }

        $autrePersonne = ($match->getUserAId() === $user) ? $match->getUserBId() : $match->getUserAId();
        if ($autrePersonne instanceof Utilisateur && $blocageRepository->isBlockedEitherWay($user, $autrePersonne)) {
            return $this->redirectToRoute('app_messagerie');
        }

        $peutDiscuter = $match->isActif();

        if ($request->isMethod('POST') && $peutDiscuter) {
            $contenu = $request->request->get('message');
            
            if (!empty(trim($contenu))) {
                $message = new Message();
                $message->setContenu($contenu);
                $message->setAuteurId($user->getId());
                $message->setDateEnvoi(new \DateTime());
                $message->setIdConversation($conversation);
                $message->setStatut('non-lu');
                $message->setIdMessage(random_int(1, 999999));
                $em->persist($message);
                $em->flush();

                //Notification "Cloche" interne pour le destinataire
                $lienTchat = '/chat/' . $conversation->getId();
                $this->creerNotification($autrePersonne, '💬 Nouveau message de ' . $user->getPseudo(), $lienTchat, $em);

                //Notification E-mail si l'autre personne n'est pas connectée
                if ($this->estHorsLigne($autrePersonne)) {
                    $notifService->envoyerEmailSiAutorise(
                        $autrePersonne, 
                        'Tu as reçu un message ! 💬', 
                        '<p>' . $user->getPseudo() . ' t\'a envoyé un nouveau message. <br>Connecte-toi vite pour lui répondre !</p>'
                    );
                }
                
                // On sauvegarde la notification
                $em->flush();

                return $this->redirectToRoute('app_chat_show', ['id' => $conversation->getId()]);
            }
        }

        $messagesNonLus = $conversation->getMessages()->filter(function($msg) use ($user) {
            return $msg->getAuteurId() !== $user->getId() && $msg->getStatut() === 'non-lu';
        });
        
        foreach ($messagesNonLus as $msg) {
            $msg->setStatut('lu');
        }
        if (count($messagesNonLus) > 0) {
            $em->flush();
        }

        return $this->render('chat/show.html.twig', [
            'conversation' => $conversation,
            'autrePersonne' => $autrePersonne,
            'peutDiscuter' => $peutDiscuter,
        ]);
    }

    /**
     * Crée une notification dans la base de données
     */
    private function creerNotification(Utilisateur $user, string $message, string $lien, EntityManagerInterface $em): void
    {
        $notification = new AppNotification();
        $notification->setUser($user);
        $notification->setMessage($message);
        $notification->setLien($lien);
        $notification->setEstLu(false);
        $notification->setDateCreation(new \DateTime());
        
        $em->persist($notification);
    }

    /**
     * Vérifie si l'utilisateur est inactif depuis plus de 5 minutes
     */
    private function estHorsLigne(Utilisateur $user): bool
    {
        $derniereActivite = $user->getDerniereActiviteAt();
        
        if ($derniereActivite === null) {
            return true; // S'il n'a jamais eu d'activité enregistrée, il est hors ligne
        }

        // Si la date actuelle MOINS 5 minutes est plus récente que sa dernière activité, il est hors ligne
        $limite = new \DateTime('-5 minutes');
        return $derniereActivite < $limite;
    }
}
