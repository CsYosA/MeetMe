<?php

namespace App\Controller;

use App\Entity\Like;
use App\Entity\Matchs;
use App\Entity\AppNotification;
use App\Entity\Utilisateur;
use App\Repository\LikeRepository;
use App\Repository\UtilisateurRepository;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;


#[IsGranted('ROLE_USER')] // Il faut être connecté pour swiper
class SwipeController extends AbstractController
{
    #[Route('/swipe/{id}/{action}', name: 'app_swipe')]
    public function swipe(
        int $id, 
        string $action, 
        UtilisateurRepository $userRepo, 
        LikeRepository $likeRepo, 
        EntityManagerInterface $em,
        NotificationService $notifService
    ): Response {
        
        /** @var Utilisateur $userA */
        $userA = $this->getUser(); // Moi (celui qui swipe)
        $userB = $userRepo->find($id); // La personne que je regarde

        //On vérifie que la cible existe et qu'on ne se like pas soi-même
        if (!$userB || $userA === $userB) {
            return $this->redirectToRoute('app_home'); 
        }

        // On bloque si j'ai déjà swipé cette personne
        $existingLike = $likeRepo->findOneBy([
            'sourceUserId' => $userA,
            'targetUserId' => $userB
        ]);

        if ($existingLike) {
            $this->addFlash('warning', 'Tu as déjà réagi à ce profil !');
            return $this->redirectToRoute('app_home');
        }

        $isLike = ($action === 'like'); // Si l'URL dit "like" -> true. Sinon "dislike" -> false.

        $like = new Like();
        $like->setIdLike(rand(1, 999999)); 
        $like->setSourceUserId($userA);
        $like->setTargetUserId($userB);
        $like->setDateLike(new \DateTime());
        $like->setIsLike($isLike); 

        $em->persist($like); // On prépare la sauvegarde

       
        
        // Si c'est un SWIPE DROIT
        if ($isLike) {
            // L'autre m'a-t-il déjà dit Oui ?
            $mutualLike = $likeRepo->findOneBy([
                'sourceUserId' => $userB,
                'targetUserId' => $userA,
                'isLike' => true
            ]);

            if ($mutualLike) {
                //C'EST UN MATCH !
                
                $match = new Matchs();
                $match->setIdMatch(rand(1, 999999));
                $match->setUserAId($userA);
                $match->setUserBId($userB);
                $match->setDateMatch(new \DateTime());
                $match->setActif(true);
                
                $em->persist($match);
                $em->flush(); 

                $urlTchat = '/chat/start/' . $match->getId();

                // Notifs "Cloche" pour les deux utilisateurs avec le VRAI lien
                $this->creerNotification($userA, '💥 Tu as matché avec ' . $userB->getPseudo() . ' !', $urlTchat, $em);
                $this->creerNotification($userB, '💥 Tu as matché avec ' . $userA->getPseudo() . ' !', $urlTchat, $em);

                // Envoi Email SEULEMENT si User B est hors ligne (inactif > 5 mins)
                // (User A vient de cliquer, donc il est forcément en ligne, pas besoin de mail pour lui)
                if ($this->estHorsLigne($userB)) {
                    $notifService->envoyerEmailSiAutorise($userB, 'Nouveau Match ! 🎉', '<p>Félicitations, tu as matché avec ' . $userA->getPseudo() . ' ! Connecte-toi vite.</p>');
                }

                $this->addFlash('success', ' C\'est un Match avec ' . $userB->getPseudo() . ' !');

            } else {
                // C'EST UN SIMPLE LIKE (Pas encore de match)
                
                // Notif "Cloche" pour la cible avec le lien vers mon profil !
                $this->creerNotification($userB, 'Quelqu\'un a flashé sur toi !', '/profil/' . $userA->getId(), $em);

                // Envoi Email SEULEMENT si User B est hors ligne
                if ($this->estHorsLigne($userB)) {
                    $notifService->envoyerEmailSiAutorise($userB, 'Quelqu\'un a flashé sur toi ! 👀', '<p>Un utilisateur vient de liker ton profil. Connecte-toi vite pour le découvrir !</p>');
                }

                $this->addFlash('success', 'Ton Like a bien été envoyé !');
            }
        } 
        // Si c'est un SWIPE GAUCHE 
        else {
            // On a déjà enregistré $isLike = false au début.
        }

        
        $em->flush(); 

        return $this->redirectToRoute('app_discover'); 
    }

    

    /**
     * Crée une notification dans la base de données
     */
    private function creerNotification(Utilisateur $user, string $message, string $lien, EntityManagerInterface $em): void
    {
        $notification = new AppNotification();
        $notification->setUser($user);
        $notification->setMessage($message);
        $notification->setLien($lien);
        $notification->setEstLu(false);
        $notification->setDateCreation(new \DateTime());
        
        $em->persist($notification);
    }

    /**
     * Vérifie si l'utilisateur est inactif depuis plus de 5 minutes
     */
    private function estHorsLigne(Utilisateur $user): bool
    {
        $derniereActivite = $user->getDerniereActiviteAt();
        
        if ($derniereActivite === null) {
            return true; // S'il n'a jamais eu d'activité enregistrée, il est hors ligne
        }

        // Si la date actuelle MOINS 5 minutes est plus récente que sa dernière activité, il est hors ligne
        $limite = new \DateTime('-5 minutes');
        return $derniereActivite < $limite;
    }

   
   #[Route('/decouverte/{offset}', name: 'app_discover', defaults: ['offset' => 0])]
    public function discover(int $offset, UtilisateurRepository $userRepo, LikeRepository $likeRepo): Response
    {
        $me = $this->getUser(); 
        
        //On récupère les IDs déjà swipés
        $mesInteractions = $likeRepo->findBy(['sourceUserId' => $me]);
        $idsDejaSwipes = [];
        foreach ($mesInteractions as $interaction) {
            $idsDejaSwipes[] = $interaction->getTargetUserId()->getId();
        }

        //On récupère TOUS les profils valides (pas moi, pas déjà swipés)
        $tousLesUsers = $userRepo->findAll();
        $usersNonSwipes = [];

        foreach ($tousLesUsers as $u) {
            if ($u !== $me && !in_array($u->getId(), $idsDejaSwipes)) {
                $usersNonSwipes[] = $u; // On remplit notre liste de candidats
            }
        }

        //Sécurité : si l'offset dans l'URL est invalide, on le corrige
        if ($offset < 0) {
            $offset = 0;
        } elseif ($offset >= count($usersNonSwipes) && count($usersNonSwipes) > 0) {
            $offset = count($usersNonSwipes) - 1;
        }

        //On cible l'utilisateur actuel selon l'offset
        $targetUser = $usersNonSwipes[$offset] ?? null;

        // On calcule s'il y a quelqu'un avant et quelqu'un après
        $prevOffset = ($offset > 0) ? $offset - 1 : null;
        $nextOffset = ($offset < count($usersNonSwipes) - 1) ? $offset + 1 : null;

        return $this->render('swipe/discover.html.twig', [
            'targetUser' => $targetUser,
            'prevOffset' => $prevOffset,
            'nextOffset' => $nextOffset
        ]);
    }

    #[Route('/profil/{id}', name: 'app_profil_public')]
    public function profilPublic(Utilisateur $user): Response
    {
        // On renvoie vers la VRAIE page de profil avec les données de l'utilisateur
        return $this->render('swipe/profil_public.html.twig', [
            'targetUser' => $user
        ]);
    }

    /**
     * Affiche une photo uniquement grâce à son ID
     */
    #[Route('/photo/profil/{id}', name: 'app_photo_by_id')]
    public function afficherPhotoParId(int $id, EntityManagerInterface $em): Response
    {
        // On cherche la ligne de la photo dans la base de données grâce à l'ID
        $photo = $em->getRepository(Photo::class)->find($id);

        //Si l'ID n'existe pas en BDD, on renvoie une image par défaut
        if (!$photo || !$photo->getUrl()) {
            return $this->redirect('https://ui-avatars.com/api/?name=Inconnu&size=400');
        }

        // Si la photo existe, on redirige le navigateur vers le vrai fichier physique
        $cheminImage = '/uploads/photos/' . $photo->getUrl();
        
        return $this->redirect($cheminImage);
    }
}