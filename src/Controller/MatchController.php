<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Repository\BlocageRepository;
use App\Repository\MatchsRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class MatchController extends AbstractController
{
   #[Route('/mes-matchs', name: 'app_mes_matchs')]
    public function index(MatchsRepository $matchRepo, BlocageRepository $blocageRepository): Response
    {
        /** @var Utilisateur|null $me */
        $me = $this->getUser();
        if (!$me instanceof Utilisateur) {
            throw $this->createAccessDeniedException();
        }

        $blockedIds = $blocageRepository->findBlockedIdsByUser($me);

        $matchsA = $matchRepo->findBy(['userA_id' => $me]);
        $matchsB = $matchRepo->findBy(['userB_id' => $me]);
        $tousLesMatchsBruts = array_merge($matchsA, $matchsB);

        $matchsValides = [];

        foreach ($tousLesMatchsBruts as $match) {
            try {
                $otherUser = $match->getUserAId() === $me ? $match->getUserBId() : $match->getUserAId();

                if ($otherUser !== null && $otherUser->getPseudo() !== null) {
                    
                    if (!in_array($otherUser->getId(), $blockedIds, true)) {
                        $matchsValides[] = $match;
                    }
                }
            } catch (\Doctrine\ORM\EntityNotFoundException $e) {
                continue;
            }
        }

        usort($matchsValides, function($a, $b) {
            return $b->getDateMatch() <=> $a->getDateMatch();
        });

        return $this->render('match/index.html.twig', [
            'matchs' => $matchsValides,
        ]);
    }
}
