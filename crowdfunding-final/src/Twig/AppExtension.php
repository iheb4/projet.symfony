<?php

namespace App\Twig;

use App\Entity\Projet;
use App\Entity\User;
use App\Repository\MessageRepository;
use App\Service\Money;
use App\Service\Photo;
use App\Service\Photos;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Extension\AbstractExtension;
use Twig\Markup;
use Twig\TwigFilter;
use Twig\TwigFunction;

class AppExtension extends AbstractExtension
{
    /** @var array<string, string> */
    private array $icones = [];

    public function __construct(
        private readonly Security $security,
        private readonly MessageRepository $messages,
        private readonly Photos $photos,
        #[Autowire('%kernel.project_dir%')] private readonly string $projectDir,
    ) {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('tnd', Money::format(...)),
            new TwigFilter('date_fr', $this->dateFr(...)),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('icone', $this->icone(...), ['is_safe' => ['html']]),
            new TwigFunction('couverture', $this->couverture(...)),
            new TwigFunction('photo', $this->photos->photo(...)),
            new TwigFunction('messages_non_lus', $this->messagesNonLus(...)),
        ];
    }

    public function dateFr(?\DateTimeInterface $date, bool $heure = false): string
    {
        if (null === $date) {
            return '';
        }
        $mois = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        $texte = $date->format('j').' '.$mois[(int) $date->format('n') - 1].' '.$date->format('Y');

        return $heure ? $texte.' à '.$date->format('H:i') : $texte;
    }

    /** Insère une icône SVG (jeu « Lucide », licence ISC) directement dans la page. */
    public function icone(string $nom, string $classe = ''): Markup
    {
        if (!isset($this->icones[$nom])) {
            $fichier = $this->projectDir.'/templates/icones/'.basename($nom).'.svg';
            $svg = is_file($fichier) ? trim((string) file_get_contents($fichier)) : '';
            // Les métadonnées (C2PA) ne servent pas à l'affichage : on ne les copie pas dans chaque page.
            $this->icones[$nom] = (string) preg_replace(['#<metadata>.*?</metadata>#s', '# xmlns:c2pa="[^"]*"#'], '', $svg);
        }
        $svg = preg_replace('/<svg\b/', '<svg class="icone '.htmlspecialchars($classe).'" aria-hidden="true" focusable="false"', $this->icones[$nom], 1);

        return new Markup((string) $svg, 'UTF-8');
    }

    /**
     * Image de couverture : photo envoyée par l'équipe, ou photo réelle par défaut.
     * {{ couverture(projet) }} affiche l'adresse ; .alt, .position, .srcset et .secours sont disponibles.
     */
    public function couverture(Projet $projet, int $largeur = 800, ?int $hauteur = 500): Photo
    {
        return $this->photos->couverture($projet, $largeur, $hauteur);
    }

    public function messagesNonLus(): int
    {
        $user = $this->security->getUser();

        return $user instanceof User ? $this->messages->compterNonLus($user) : 0;
    }
}
