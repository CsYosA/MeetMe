<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\RegistrationFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\FormError;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function register(Request $request, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager): Response
    {
        $user = new Utilisateur();
        $user->setIsVerified(false); // By default, account not verified until admin aproval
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

            // encode the plain password
            $user->setMdp($userPasswordHasher->hashPassword($user, $plainPassword));
            // Generate a unique filename to avoid security issues
            $identityFileName = sprintf('id-%s.%s', bin2hex(random_bytes(12)), $identityDocument->guessExtension());
            $uploadDirectory = $this->getParameter('kernel.project_dir').'/public/uploads/identity-cards';
            // Create the upload directory if it doesn't exist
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
            // set path for access from database
            $user->setPieceIdentitePath('uploads/identity-cards/'.$identityFileName);
            $entityManager->persist($user);
            $entityManager->flush();

            return $this->redirectToRoute('app_profil_edit');
        }

        return $this->render('registration/register.html.twig', ['registrationForm' => $form,]);
    }
}
