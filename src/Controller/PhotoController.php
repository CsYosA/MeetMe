<?php

namespace App\Controller;

use App\Entity\Photo;
use App\Form\PhotoType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\HttpFoundation\File\Exception\FileException;

class PhotoController extends AbstractController
{
    #[Route('/profil/photo/ajouter', name: 'app_photo_add')]
    public function add(Request $request, EntityManagerInterface $em, SluggerInterface $slugger): Response
    {
        $user = $this->getUser();
        if (!$user || !$user->getProfil()) {
            return $this->redirectToRoute('app_login');
        }

        $profil = $user->getProfil();
        $form = $this->createForm(PhotoType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('image')->getData();

            if ($imageFile) {

                $extension = $imageFile->guessExtension();
                if (!in_array($extension, ['jpg', 'jpeg', 'png'])) {
                    $this->addFlash('error', 'Format non supporté (JPEG ou PNG uniquement).');
                    return $this->redirectToRoute('app_photo_add');
                }

                if ($imageFile->getSize() > 2 * 1024 * 1024) {
                    $this->addFlash('error', 'Le fichier est trop lourd (Maximum 2 Mo).');
                    return $this->redirectToRoute('app_photo_add');
                }

              

                $newFilename = uniqid().'.'.$extension;

                try {
                    $imageFile->move(
                        $this->getParameter('photos_directory'),
                        $newFilename
                    );
                    
                    $photo = new Photo();
                    $photo->setUrl($newFilename);
                    $photo->setProfil($profil);
                    $photo->setIdProfil($profil); 
                    $photo->setOrdre(count($profil->getPhotos()) + 1);
                    $photo->setIdPhoto(rand(1, 999999));
                    
                    $em->persist($photo);
                    $em->flush();

                    $this->addFlash('success', 'Photo enregistrée et validée !');
                } catch (FileException $e) {
                    $this->addFlash('error', 'Erreur lors du stockage de l\'image.');
                }
            }

            return $this->redirectToRoute('app_profil');
        }

        return $this->render('photo/add.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/profil/photo/supprimer/{id}', name: 'app_photo_delete', methods: ['GET'])]
    public function delete(Photo $photo, EntityManagerInterface $em): Response
    {
        if ($photo->getProfil() === $this->getUser()->getProfil()) {
            $filePath = $this->getParameter('photos_directory').'/'.$photo->getUrl();
            if (file_exists($filePath)) {
                unlink($filePath);
            }

            $em->remove($photo);
            $em->flush();
            $this->addFlash('success', 'Photo supprimée.');
        }

        return $this->redirectToRoute('app_profil');
    }
}