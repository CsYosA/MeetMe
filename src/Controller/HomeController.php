<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        if ($this->getUser()) { // Si l'utilisateur est connecté, redirige vers la page de découverte des autres utilisateurs
            return $this->redirectToRoute('app_discover');
        }

        return $this->render('home/index.html.twig');
    }
}
