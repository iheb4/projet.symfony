<?php

namespace App\Command;

use App\Repository\UserRepository;
use App\Service\ComptesDemo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:mots-de-passe', description: 'Renouvelle les mots de passe des comptes de démonstration, sans toucher aux autres données')]
class MotsDePasseCommand extends Command
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly ComptesDemo $comptes,
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $demo = $this->users->findBy(['email' => ComptesDemo::EMAILS], ['id' => 'ASC']);
        if ([] === $demo) {
            $io->note('Aucun compte de démonstration dans la base.');

            return Command::SUCCESS;
        }

        $fichier = $this->comptes->renouveler($demo);
        $this->em->flush();
        $io->success(sprintf('%d mots de passe renouvelés. Ils sont dans %s', \count($demo), $fichier));

        return Command::SUCCESS;
    }
}
