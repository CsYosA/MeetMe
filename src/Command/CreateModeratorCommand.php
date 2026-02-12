<?php

namespace App\Command;

use App\Entity\Utilisateur;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;


#[AsCommand(
    name: 'app:create-moderator',
    description: 'Crée un nouveau compte modérateur ou promeut un utilisateur existant',
)]
class CreateModeratorCommand extends Command
{
    public function __construct(
        private UtilisateurRepository $utilisateurRepository,
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::OPTIONAL, 'Email du modérateur')
            ->setHelp('Cette commande permet de créer un nouveau compte modérateur ou de promouvoir un utilisateur existant au rôle de modérateur.');
    }



    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = $input->getArgument('email');

        // if th e mail is not given we ask for it
        if (!$email) {
            $helper = $this->getHelper('question');
            $question = new Question('Entrez l\'email du modérateur : ');
            $email = $helper->ask($input, $output, $question);
        }


        if (!$email) {
            $io->error('L\'email est obligatoire.');
            return Command::FAILURE;

        }

        //  existe déjà?
        $utilisateur = $this->utilisateurRepository->findOneBy(['email' => $email]);

        if ($utilisateur) {

            // oui existe
            $roles = $utilisateur->getRoles();

            if (in_array('ROLE_MODERATOR', $roles)) {
                $io->warning(sprintf('L\'utilisateur %s (%s) est déjà modérateur.', $utilisateur->getPseudo(), $email));
                return Command::SUCCESS;
            }




            $roles[] = 'ROLE_MODERATOR';
            $utilisateur->setRoles($roles);

            $this->entityManager->flush();

            $io->success(sprintf(
                'L\'utilisateur %s (%s) a été promu modérateur avec succès !',
                $utilisateur->getPseudo(),
                $email
            ));

            return Command::SUCCESS;

        }


        $io->section('Création d\'un nouveau compte modérateur');

        $helper = $this->getHelper('question');
        $pseudoQuestion = new Question('Pseudo du modérateur : ');
        $pseudo = $helper->ask($input, $output, $pseudoQuestion);

        if (!$pseudo) {

            $io->error('Le pseudo est obligatoire.');
            return Command::FAILURE;
        }

        $existingUser = $this->utilisateurRepository->findOneBy(['pseudo' => $pseudo]);
        if ($existingUser) {

            $io->error(sprintf('Le pseudo "%s" est déjà utilisé.', $pseudo));
            return Command::FAILURE;
        }

        $passwordQuestion = new Question('Mot de passe : ');
        $passwordQuestion->setHidden(true);
        $passwordQuestion->setHiddenFallback(false);
        $password = $helper->ask($input, $output, $passwordQuestion);

        if (!$password || strlen($password) < 6) {
            $io->error('Le mot de passe doit contenir au moins 6 caractères.');
            return Command::FAILURE;
        }

        $moderateur = new Utilisateur();
        $moderateur->setEmail($email);
        $moderateur->setPseudo($pseudo);
        $moderateur->setMdp($this->passwordHasher->hashPassword($moderateur, $password));
        $moderateur->setRoles(['ROLE_MODERATOR']);
        $moderateur->setEtatCompte('ACTIF'); // Compte actif directement
        $moderateur->setIsVerified(true); // Pas besoin de vérification pour un modérateur

        $this->entityManager->persist($moderateur);
        $this->entityManager->flush();

        $io->success(sprintf(
            'Le compte modérateur a été créé avec succès !%sEmail: %s%sPseudo: %s',
            PHP_EOL,
            $email,
            PHP_EOL,
            $pseudo


        ));

        $io->note('Le modérateur peut maintenant se connecter et accéder à l\'interface de modération.');

        return Command::SUCCESS;







    }
}
