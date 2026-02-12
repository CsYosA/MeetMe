<?php

namespace App\Security;

use App\Entity\Utilisateur;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * Listener qui vérifie si le compte est vérifié (is_verified = true) lors de la connexion
 */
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

        // Vérifier is_verified
        if (!$user->isVerified()) {
            // Message flash pour informer l'utilisateur
            $request = $event->getRequest();
            $session = $request->getSession();
            $session->getFlashBag()->add('warning', 'Votre compte est en attente de vérification par un modérateur. Vous recevrez un email une fois votre compte validé.');

            $this->tokenStorage->setToken(null);

            $session->invalidate();

            $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_login')));
        }
    }
}
