<?php

namespace App\Service;

use App\Entity\Utilisateur;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class NotificationService
{
    private $mailer;

    // Le constructeur demande automatiquement à Symfony de nous fournir le Mailer
    public function __construct(MailerInterface $mailer)
    {
        $this->mailer = $mailer;
    }

    /**
     * Cette fonction vérifie les préférences de l'utilisateur avant d'envoyer l'e-mail
     */
    public function envoyerEmailSiAutorise(Utilisateur $user, string $sujet, string $contenuHtml): void
    {
        $prefs = $user->getPrefNotification();

        // Si l'utilisateur a autorisé les emails OU s'il n'a pas encore de préférences 
        $emailAutorise = ($prefs && $prefs->isEmailActive() === true) || !$prefs;

        if ($emailAutorise) {
            $email = (new Email())
                ->from('ghroumghada@gmail.com')
                ->to($user->getEmail())
                ->subject($sujet)
                ->html($contenuHtml);

            $this->mailer->send($email);
        }
    }
}