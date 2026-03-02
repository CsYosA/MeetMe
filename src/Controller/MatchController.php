<?php

namespace App\Controller;

use App\Repository\MatchsRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class MatchController extends AbstractController
{
    #[Route('/mes-matchs', name: 'app_mes_matchs')]
    public function index(MatchsRepository $matchRepo): Response
    {
        $me = $this->getUser();
        
        // On récupère tous les matchs où je suis User A
        $matchsA = $matchRepo->findBy(['userA_id' => $me]);
        // On récupère tous les matchs où je suis User B
        $matchsB = $matchRepo->findBy(['userB_id' => $me]);
        
        // On fusionne les deux listes
        $tousMesMatchs = array_merge($matchsA, $matchsB);

        // On les trie pour avoir les plus récents en premier
        usort($tousMesMatchs, function($a, $b) {
            return $b->getDateMatch() <=> $a->getDateMatch();
        });

        return $this->render('match/index.html.twig', [
            'matchs' => $tousMesMatchs,
        ]);
    }
}