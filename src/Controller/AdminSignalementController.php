<?php

namespace App\Controller;

use App\Entity\Signalement;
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
            $em->getConnection()->executeQuery('SET FOREIGN_KEY_CHECKS=0');
            $allReports = $em->getRepository(Signalement::class)->findBy(['cible' => $cible]);
            foreach ($allReports as $report) {
                $em->remove($report);
            }

            $em->remove($cible);
            $em->flush(); 
            $em->getConnection()->executeQuery('SET FOREIGN_KEY_CHECKS=1');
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
}
