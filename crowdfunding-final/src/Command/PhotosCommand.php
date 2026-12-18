<?php

namespace App\Command;

use App\Service\Photos;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Copie les photos du site dans public/img/photos/ pour qu'elles s'affichent
 * même sans connexion internet (démonstration hors ligne).
 */
#[AsCommand(name: 'app:photos', description: 'Télécharge les photos du site dans public/img/photos (affichage sans internet)')]
final class PhotosCommand extends Command
{
    public function __construct(
        private readonly HttpClientInterface $http,
        #[Autowire('%kernel.project_dir%/public/'.Photos::DOSSIER)] private readonly string $dossier,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('force', null, InputOption::VALUE_NONE, 'Télécharger à nouveau les photos déjà présentes');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if (!is_dir($this->dossier) && !mkdir($this->dossier, 0o775, true) && !is_dir($this->dossier)) {
            $io->warning('Impossible de créer '.$this->dossier);

            return Command::SUCCESS;
        }

        $manquantes = array_filter(
            array_keys(Photos::CATALOGUE),
            fn (string $cle) => $input->getOption('force') || !is_file($this->chemin($cle)),
        );
        if ([] === $manquantes) {
            $io->writeln('Photos : déjà présentes en local.');

            return Command::SUCCESS;
        }

        $io->writeln(sprintf('Téléchargement de %d photo(s)...', \count($manquantes)));
        $copiees = 0;
        foreach ($manquantes as $cle) {
            try {
                $reponse = $this->http->request('GET', Photos::source($cle), ['timeout' => 8, 'max_duration' => 30]);
                $contenu = $reponse->getContent();
            } catch (ExceptionInterface $e) {
                // Pas d'internet : inutile d'attendre pour chaque photo.
                $io->warning('Photos non téléchargées ('.$e->getMessage().'). Le site les chargera en ligne, ou affichera les illustrations.');

                return Command::SUCCESS;
            }

            if (!str_starts_with($contenu, "\xFF\xD8")) {
                $io->writeln(' - '.$cle.' : réponse inattendue, ignorée');
                continue;
            }
            file_put_contents($this->chemin($cle), $contenu);
            $io->writeln(sprintf(' - %s (%d Ko)', $cle, intdiv(\strlen($contenu), 1024)));
            ++$copiees;
        }

        $io->success(sprintf('%d photo(s) copiée(s) dans public/%s.', $copiees, Photos::DOSSIER));

        return Command::SUCCESS;
    }

    private function chemin(string $cle): string
    {
        return $this->dossier.'/'.$cle.'.jpg';
    }
}
