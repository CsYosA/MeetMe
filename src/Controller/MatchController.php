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
        
        // On récupère tous les matchs où je suis User A
        $matchsA = $matchRepo->findBy(['userA_id' => $me]);
        // On récupère tous les matchs où je suis User B
        $matchsB = $matchRepo->findBy(['userB_id' => $me]);
        
        // On fusionne les deux listes
        $tousMesMatchs = array_merge($matchsA, $matchsB);

        // On retire les profils bloqués dans les deux sens
        if ($blockedIds !== []) {
            $tousMesMatchs = array_values(array_filter($tousMesMatchs, static function ($match) use ($me, $blockedIds): bool {
                $otherUser = $match->getUserAId() === $me ? $match->getUserBId() : $match->getUserAId();
                if (!$otherUser) {
                    return false;
                }

                return !in_array($otherUser->getId(), $blockedIds, true);
            }));
        }

        // On les trie pour avoir les plus récents en premier
        usort($tousMesMatchs, function($a, $b) {
            return $b->getDateMatch() <=> $a->getDateMatch();
        });

        return $this->render('match/index.html.twig', [
            'matchs' => $tousMesMatchs,
        ]);
    }
}