<?php

namespace App\Controller;

use App\Entity\Conversation;
use App\Entity\Message;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/chat')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
class ChatController extends AbstractController
{
    #[Route('/{id}', name: 'app_chat_show', methods: ['GET', 'POST'])]
    public function show(Conversation $conversation, Request $request, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        $match = $conversation->getIdMatch();

        if ($match->getUserAId() !== $user && $match->getUserBId() !== $user) {
            throw $this->createAccessDeniedException('Vous n\'avez pas l\'autorisation de voir cette conversation.');
        }

        $autrePersonne = ($match->getUserAId() === $user) ? $match->getUserBId() : $match->getUserAId();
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
}