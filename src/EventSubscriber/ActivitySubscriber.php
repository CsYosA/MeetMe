<?php

namespace App\EventSubscriber;

use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class ActivitySubscriber implements EventSubscriberInterface
{
    private EntityManagerInterface $em;
    private Security $security;

    public function __construct(EntityManagerInterface $em, Security $security)
    {
        $this->em = $em;
        $this->security = $security;
    }

    // On dit à Symfony : "Écoute chaque chargement de page (REQUEST)"
    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => 'onKernelRequest',
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        // On s'assure que c'est bien la page principale qui charge 
        if (!$event->isMainRequest()) {
            return;
        }

        // On récupère l'utilisateur actuellement connecté
        $user = $this->security->getUser();

        if ($user instanceof Utilisateur) {
            
            $lastActivity = $user->getDerniereActiviteAt();
            $now = new \DateTime();

           
            // on ne met à jour l'heure que si sa dernière activité date d'il y a plus d'une minute !
            if (!$lastActivity || $lastActivity < new \DateTime('-1 minute')) {
                $user->setDerniereActiviteAt($now);
                
                // On sauvegarde  en arrière-plan
                $this->em->flush();
            }
        }
    }
}