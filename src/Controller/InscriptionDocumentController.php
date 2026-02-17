<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Permet à un utilisateur dont le compte est en DEMANDE_COMPLEMENT
 * de re-uploader un document d'identité
 */
#[IsGranted('ROLE_USER')]
class InscriptionDocumentController extends AbstractController
{
    #[Route('/inscription/document', name: 'app_inscription_document')]
    public function uploadDocument(Request $request, EntityManagerInterface $entityManager): Response
    {
        /** @var Utilisateur $user */
        $user = $this->getUser();

        // Vérifier que l'utilisateur est bien en état DEMANDE_COMPLEMENT
        if ($user->getEtatCompte() !== 'DEMANDE_COMPLEMENT') {
            $this->addFlash('info', 'Votre compte ne nécessite pas de complément de document.');
            return $this->redirectToRoute('app_home');
        }

        // Traiter le formulaire si soumis
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('upload_document', (string) $request->request->get('_token'))) {
                $this->addFlash('danger', 'Token de sécurité invalide. Réessayez.');
                return $this->redirectToRoute('app_inscription_document');
            }

            $document = $request->files->get('document');

            if (!$document instanceof UploadedFile) {
                $this->addFlash('danger', 'Veuillez sélectionner un document.');
                return $this->render('registration/upload_identity_document.html.twig', [
                    'motif' => $user->getInscriptionMotif(),
                ]);
            }

            // Vérifier le type de fichier
            $allowedMimes = ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf'];
            if (!in_array($document->getMimeType(), $allowedMimes)) {
                $this->addFlash('danger', 'Format de document invalide. Formats acceptés : JPG, PNG, PDF.');
                return $this->render('registration/upload_identity_document.html.twig', [
                    'motif' => $user->getInscriptionMotif(),
                ]);
            }

            // Vérifier la taille(max 5MB)
            if ($document->getSize() > 5000000) {
                $this->addFlash('danger', 'Le document est trop volumineux. Taille maximum : 5 MB.');
                return $this->render('registration/upload_identity_document.html.twig', [
                    'motif' => $user->getInscriptionMotif(),
                ]);
            }

            // Générer un nom de fichier unique
            $newFilename = sprintf('id-%s.%s', bin2hex(random_bytes(12)), $document->guessExtension());

            // Définir le répertoire d'upload
            $uploadDirectory = $this->getParameter('kernel.project_dir') . '/public/uploads/identity-cards';

            // Créer le répertoire s'il n'existe pas
            if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0775, true) && !is_dir($uploadDirectory)) {
                $this->addFlash('danger', 'Erreur lors de la création du répertoire. Contactez le support.');
                return $this->render('registration/upload_identity_document.html.twig', [
                    'motif' => $user->getInscriptionMotif(),
                ]);
            }

            // Déplacer le fichier
            try {
                $document->move($uploadDirectory, $newFilename);
            } catch (FileException $e) {
                $this->addFlash('danger', 'Erreur lors de l\'upload du document. Réessayez.');
                return $this->render('registration/upload_identity_document.html.twig', [
                    'motif' => $user->getInscriptionMotif(),
                ]);
            }

            // Supprimer l'ancien document si existe
            if ($user->getPieceIdentitePath()) {
                $oldFile = $this->getParameter('kernel.project_dir') . '/public/' . $user->getPieceIdentitePath();
                if (file_exists($oldFile)) {
                    @unlink($oldFile);
                }
            }

            // Mettre à jour le chemin du document
            $user->setPieceIdentitePath('uploads/identity-cards/' . $newFilename);

            // Remettre le compte en attente de vérification
            $user->setEtatCompte('EN_ATTENTE_VERIF');
            $user->setIsVerified(false);

            // Réinitialiser la traçabilité pour le nouveau cycle
            $user->setInscriptionDecisionAt(null);
            $user->setInscriptionDecisionBy(null);
            $user->setInscriptionMotif(null);

            $entityManager->flush();

            $this->addFlash('success', 'Votre document a été envoyé. Votre inscription sera réexaminée par un modérateur.');

            // Déconnecter l'utilisateur
            return $this->redirectToRoute('app_logout');
        }

        // Afficher le formulaire
        return $this->render('registration/upload_identity_document.html.twig', [
            'motif' => $user->getInscriptionMotif(),
        ]);





    }
}
