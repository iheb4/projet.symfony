<?php

namespace App\Command;

use App\Service\ProjetsDemo;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:projets-demo', description: 'Ajoute les projets de démonstration manquants (sans doublon, sans toucher aux autres données)')]
final class ProjetsDemoCommand extends Command
{
    public function __construct(private readonly ProjetsDemo $projetsDemo)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $ajoutes = $this->projetsDemo->ajouter();
        if ($ajoutes > 0) {
            $output->writeln(sprintf('%d projet(s) de démonstration ajouté(s).', $ajoutes));
        }

        return Command::SUCCESS;
    }
}
