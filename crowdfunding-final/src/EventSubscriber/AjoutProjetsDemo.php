<?php

namespace App\EventSubscriber;

use App\Service\ProjetsDemo;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Ajoute les projets de démonstration à la première visite du site, quelle que
 * soit la base utilisée (MySQL de XAMPP ou SQLite). Une fois fait pour une base,
 * un petit fichier dans var/ évite de refaire la vérification.
 */
final class AjoutProjetsDemo implements EventSubscriberInterface
{
    public function __construct(
        private readonly ProjetsDemo $projetsDemo,
        private readonly Connection $connexion,
        #[Autowire('%kernel.project_dir%/var')] private readonly string $dossier,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['ajouter', 4]];
    }

    public function ajouter(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }
        $parametres = $this->connexion->getParams();
        $base = md5(json_encode([$parametres['driver'] ?? '', $parametres['host'] ?? '', $parametres['dbname'] ?? '', $parametres['path'] ?? '']) ?: '');
        $repere = $this->dossier.'/projets-demo-ajout-'.$base.'.ok';
        if (is_file($repere)) {
            return;
        }

        try {
            $this->projetsDemo->ajouter();
            @file_put_contents($repere, date('c'));
        } catch (\Throwable) {
            // Base pas encore prête : on réessaiera à la prochaine visite.
        }
    }
}
