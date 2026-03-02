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



#[Route('/moderation/signalement')]
#[IsGranted('ROLE_MODERATOR')]
class AdminSignalementController extends AbstractController
{
    // Affiche la liste des signalements (Scénario principal)
    #[Route('/', name: 'app_admin_signalements')]
    public function index(SignalementRepository $repo): Response
    {
        // On récupère tous les signalements, les plus récents en premier
        $signalements = $repo->findBy([], ['dateCreation' => 'DESC']);

        return $this->render('admin_signalement/index.html.twig', [
            'signalements' => $signalements,
        ]);
    }

    // Traitement du signalement (Scénarios : Bloquer, Avertir, Rien + Motif)
    #[Route('/{id}/traiter', name: 'app_admin_signalement_traiter', methods: ['POST'])]
    public function traiter(Signalement $signalement, Request $request, EntityManagerInterface $em, MailerInterface $mailer): Response    {
        // Scénario exceptionnel : "signalement déjà traité"
        if ($signalement->getStatut() === 'traité') {
            $this->addFlash('warning', 'Ce signalement a déjà été traité.');
            return $this->redirectToRoute('app_admin_signalements');
        }

        // On récupère ce que le modérateur a cliqué dans l'interface
        $decision = $request->request->get('decision'); 
        $motif = $request->request->get('motifAdmin');

        // Scénario alternatif:"motif manquant"
        if ($decision === 'rien' && empty(trim($motif))) {
            $this->addFlash('error', 'Le motif est OBLIGATOIRE si vous classez sans suite.');
            return $this->redirectToRoute('app_admin_signalements');
        }

    
        $signalement->setDecisionModerateur($decision);
        $signalement->setMotifAdmin($motif);
        $signalement->setStatut('traité');

        if ($signalement->getAuteur()) {
            $emailAuteur = (new TemplatedEmail())
                ->from(new Address('admin@app-rencontre.com', 'Modération - App Rencontre'))
                ->to((string) $signalement->getAuteur()->getEmail())
                ->subject('Mise à jour de votre signalement')
                ->html('<p>Bonjour, votre signalement du ' . $signalement->getDateCreation()->format('d/m/Y') . ' a été traité par un modérateur.</p><p>Décision prise : <strong>' . strtoupper($decision) . '</strong>.</p>');
            
            $mailer->send($emailAuteur);
        }

    
        if (($decision === 'avertir' || $decision === 'bloquer') && $signalement->getCible()) {
            $emailCible = (new TemplatedEmail())
                ->from(new Address('admin@app-rencontre.com', 'Modération - App Rencontre'))
                ->to((string) $signalement->getCible()->getEmail())
                ->subject('Avertissement de modération')
                ->html('<p>Bonjour, suite à un signalement concernant votre comportement, notre équipe de modération a pris la décision suivante : <strong>' . strtoupper($decision) . '</strong>.</p><p>Motif de la modération : ' . $motif . '</p><p>Merci de respecter les conditions d\'utilisation de notre application.</p>');
            
            $mailer->send($emailCible);
        }

        $em->flush();

        $this->addFlash('success', 'Le signalement a été traité. Les utilisateurs seront notifiés.');
        return $this->redirectToRoute('app_admin_signalements');
    }
}