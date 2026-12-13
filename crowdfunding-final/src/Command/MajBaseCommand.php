<?php

namespace App\Command;

use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:maj-base', description: 'Ajoute à une base existante les colonnes manquantes, sans toucher aux données')]
class MajBaseCommand extends Command
{
    public function __construct(private readonly Connection $connexion)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $colonnes = array_change_key_case($this->connexion->createSchemaManager()->listTableColumns('users'));
        if (!isset($colonnes['version_session'])) {
            $this->connexion->executeStatement('ALTER TABLE users ADD version_session INTEGER DEFAULT 0 NOT NULL');
            $output->writeln('Base mise à jour (colonne version_session).');
        }

        return Command::SUCCESS;
    }
}
