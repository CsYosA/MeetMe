<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\RegistrationFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormError;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use App\Service\NotificationService;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
public function register(Request $request, Security $security, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager, NotificationService $notifService) {        // Si un utilisateur déjà connecté et ouvre /register à la main 
        if ($this->getUser() && !$request->query->getBoolean('logged_out')) {
            $logoutResponse = $security->logout(false);  // on le déconnecte pour eviter conflit avec le nouveau compte 
            if (!$logoutResponse instanceof Response) {
                $logoutResponse = $this->redirectToRoute('app_register', ['logged_out' => 1]);
            } else {
                // Si déconnexion réussie on redirige vers la page d'inscription avec paramètre pour afficher le message de déconnexion.
                $logoutResponse->headers->set('Location', $this->generateUrl('app_register', ['logged_out' => 1]));
            }
            return $logoutResponse;
        }

        if ($request->query->getBoolean('logged_out')) {
            $this->addFlash('info', 'Vous avez été déconnecté.'); // Affichage du message de déconnexion
            return $this->redirectToRoute('app_register');
        }

        $user = new Utilisateur();
        $user->setIsVerified(false); // Par défaut , le compte n'est pas vérifié
        $user->setEtatCompte('EN_ATTENTE_VERIF');

        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();
            $identityDocument = $form->get('identityDocument')->getData();

            if (!$identityDocument instanceof UploadedFile) {
                $form->get('identityDocument')->addError(new FormError('Add a ID document in JPG or PNG format.'));
                return $this->render('registration/register.html.twig', ['registrationForm' => $form,]);
            }

            // Encodage du mot de passe pour la sécurité
            $user->setMdp($userPasswordHasher->hashPassword($user, $plainPassword));
            // Géneration d'un nom de fichier unique par fichier d'identité 
            $identityFileName = sprintf('id-%s.%s', bin2hex(random_bytes(12)), $identityDocument->guessExtension());
            $uploadDirectory = $this->getParameter('kernel.project_dir').'/public/uploads/identity-cards';
            // création du dossier de destination s'il n'existe pas 
            if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0775, true) && !is_dir($uploadDirectory)) {
                $form->get('identityDocument')->addError(new FormError('The destination folder is unavailable.'));

                return $this->render('registration/register.html.twig', ['registrationForm' => $form,]);
            }

            try {
                $identityDocument->move($uploadDirectory, $identityFileName);
            } catch (FileException) {
                $form->get('identityDocument')->addError(new FormError('Unable to save the ID document. Please try again.'));

                return $this->render('registration/register.html.twig', ['registrationForm' => $form,]);
            }
            // chemin pour document d'identité à stocker en base de données
            $user->setPieceIdentitePath('uploads/identity-cards/'.$identityFileName);
            $entityManager->persist($user);
            $entityManager->flush();

            $notifService->envoyerEmailSiAutorise(
                $user, 
                'Bienvenue sur App Rencontre ! 💖', 
                '<h1>Bienvenue ' . $user->getPseudo() . ' !</h1>
                 <p>Ton compte a bien été créé.</p>
                 <p>Nos modérateurs vont vérifier ton document d\'identité très prochainement. En attendant, tu peux déjà commencer à compléter ton profil !</p>'
            );

            return $this->redirectToRoute('app_profil_edit');
        }

        return $this->render('registration/register.html.twig', ['registrationForm' => $form,]);
    }
}
