<?php

namespace App\Controller;

use App\Entity\PrefVisibilite;
use App\Form\PrefVisibiliteType;
use App\Repository\PrefVisibiliteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]

class ParametresController extends AbstractController

{
    #[Route('/parametres', name: 'app_parametres')]
    public function index(): Response
    {
        return $this->render('parametres/index.html.twig');

    }

    #[Route('/parametres/visibilite', name: 'app_parametres_visibilite')]
    public function visibilite(
        Request $request,
        EntityManagerInterface $em,
        PrefVisibiliteRepository $prefVisibiliteRepository
    ): Response {

        /** @var \App\Entity\Utilisateur $user */
        $user = $this->getUser();

        $pref = $prefVisibiliteRepository->findByUtilisateur($user);


        if (!$pref) {
            $pref = new PrefVisibilite();
            $pref->setIdUtilisateur($user);

        }

        $form = $this->createForm(PrefVisibiliteType::class, $pref);
        $form->handleRequest($request);


        if ($form->isSubmitted() && $form->isValid()) {

            if ($pref->getAgeMinVisible() && $pref->getAgeMaxVisible()
                && $pref->getAgeMinVisible() > $pref->getAgeMaxVisible()
            ) {

                $form->get('ageMinVisible')->addError(

                    new FormError("L'âge minimum ne peut pas être supérieur à l'âge maximum.")
                );
            }

            if ($pref->getAgeMinRecherche() && $pref->getAgeMaxRecherche()
                && $pref->getAgeMinRecherche() > $pref->getAgeMaxRecherche()
            ) {

                $form->get('ageMinRecherche')->addError(
                    new FormError("L'âge minimum ne peut pas être supérieur à l'âge maximum.")
                );
            }

            if (!$form->isValid()) {
                return $this->render('parametres/visibilite.html.twig', [
                    'form' => $form->createView(),
                ]);

            }

            $em->persist($pref);
            $em->flush();

            $this->addFlash('success', 'Préférences de visibilité enregistrées !');

            return $this->redirectToRoute('app_parametres_visibilite');
        }

        return $this->render('parametres/visibilite.html.twig', [
            'form' => $form->createView(),
        ]);


    }






}
