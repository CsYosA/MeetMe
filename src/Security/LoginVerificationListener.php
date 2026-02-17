<?php

namespace App\Security;

use App\Entity\Utilisateur;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;


#[AsEventListener(event: LoginSuccessEvent::class)]
class LoginVerificationListener
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private TokenStorageInterface $tokenStorage
    ) {
    }

    public function __invoke(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();

        if (!$user instanceof Utilisateur) {
            return;
        }

        if ($user->isVerified()) {
            return;
        }

        $request = $event->getRequest();
        $session = $request->getSession();
        $etat = $user->getEtatCompte();


        if ($etat === 'DEMANDE_COMPLEMENT') {
            $session->getFlashBag()->add('warning',
                'Un complément de document est demandé. Merci d\'envoyer un nouveau document.'
            );

            $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_inscription_document')));


            return;
        }


        if ($etat === 'DESACTIVE') {
            $session->getFlashBag()->add('danger',
                'Votre inscription a été refusée. Consultez votre email pour connaître le motif.'
            );
        } else {
            $session->getFlashBag()->add('warning',
                'Votre compte est en attente de vérification par un modérateur. Vous recevrez un email une fois votre inscription validée.'
            );
        }

        $this->tokenStorage->setToken(null);

        $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_login')));
    }







}
