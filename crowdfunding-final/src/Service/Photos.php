<?php

namespace App\Service;

use App\Entity\Projet;
use Symfony\Component\Asset\Packages;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Photos réelles du site (licence Unsplash : usage libre, sans attribution obligatoire).
 *
 * Chaque photo est d'abord cherchée dans public/img/photos/ (copie locale créée par
 * « php bin/console app:photos »), sinon elle est chargée depuis images.unsplash.com.
 * Sans internet et sans copie locale, le navigateur affiche l'illustration de secours.
 */
final class Photos
{
    public const DOSSIER = 'img/photos';

    /**
     * clé => [identifiant Unsplash, texte alternatif, cadrage (x %, y %), illustration de secours].
     *
     * @var array<string, array{0: string, 1: string, 2: array{0: int, 1: int}, 3: ?string}>
     */
    public const CATALOGUE = [
        // Pages
        'hero' => ['1620509400919-a2ef8294f239', 'Une oasis de montagne dans le sud tunisien', [50, 45], 'img/illustrations/hero.svg'],
        'bande' => ['1738972327283-83bc8ac24de9', 'Un ksar du sud tunisien et ses greniers en terre', [50, 62], null],
        'projets' => ['1774604523442-198f0d187c0e', 'Barques de pêche dans un port tunisien', [50, 55], null],
        'connexion' => ['1777150895644-2ca253ee1c93', 'Deux paires de mains plantent un jeune plant', [50, 50], 'img/illustrations/hero.svg'],
        'inscription' => ['1758270705317-3ef6142d306f', 'Des étudiants réunis autour d’un ordinateur', [55, 50], 'img/illustrations/etape-proposer.svg'],

        // Étapes de « Comment ça marche »
        'etape-proposer' => ['1557734864-c78b6dfef1b1', 'Une équipe prépare son projet avec des post-it', [50, 50], 'img/illustrations/etape-proposer.svg'],
        'etape-jury' => ['1565688534245-05d6b5be184a', 'Un dossier relu autour d’une table', [50, 50], 'img/illustrations/etape-jury.svg'],
        'etape-subventionner' => ['1758524944006-ba8116008496', 'Une donatrice paie en ligne avec son téléphone', [50, 40], 'img/illustrations/etape-subventionner.svg'],
        'etape-rembourser' => ['1521791136064-7986c2920216', 'Une poignée de main', [50, 50], 'img/illustrations/etape-rembourser.svg'],

        // Couvertures des projets de démonstration (anciennes illustrations img/covers/*.svg)
        'oasis' => ['1757525473799-ce9a0319cef6', 'Palmiers dattiers chargés de dattes dans une oasis', [50, 38], 'img/covers/oasis.svg'],
        'solaire' => ['1660330589243-4c640d878052', 'Deux techniciens posent des panneaux solaires sur un toit', [55, 50], 'img/covers/solaire.svg'],
        'poterie' => ['1507022787381-b30170b5ebf4', 'Une potière façonne l’argile sur le tour', [50, 50], 'img/covers/poterie.svg'],
        'bibliotheque' => ['1610500796385-3ffc1ae2f046', 'Des enfants lisent ensemble', [50, 45], 'img/covers/bibliotheque.svg'],
        'robotique' => ['1518314916381-77a37c2a49ae', 'Des robots éducatifs alignés sur une étagère', [50, 55], 'img/covers/robotique.svg'],
        'reboisement' => ['1598335624134-5bceb5de202d', 'Des bénévoles plantent un jeune arbre en forêt', [50, 75], 'img/covers/reboisement.svg'],
        'application' => ['1764347923709-fc48487f2486', 'Un téléphone affiche un trajet sur le tableau de bord d’une voiture', [55, 50], 'img/covers/application.svg'],
        // Projets de démonstration ajoutés (ProjetsDemo)
        'potager' => ['1748432171507-c1d62fe2e859', 'Jeunes plants arrosés au goutte-à-goutte dans un potager', [50, 50], 'img/covers/projet.svg'],
        'codage' => ['1531496730074-83b638c0a7ac', 'Un formateur aide deux jeunes devant leurs écrans', [50, 40], 'img/covers/projet.svg'],
        'fablab' => ['1585980243496-fe29a36bd382', 'Des enfants découvrent une imprimante 3D', [50, 45], 'img/covers/projet.svg'],
        'dispensaire' => ['1724041875334-0a6397111c7e', 'Panneaux solaires sur le toit d’un bâtiment', [50, 50], 'img/covers/solaire.svg'],
        'peche' => ['1774604523442-198f0d187c0e', 'Barques de pêche amarrées dans un port tunisien', [55, 60], 'img/covers/projet.svg'],
        'maraichage' => ['1780657541971-80112a50862a', 'Parcelles cultivées au pied des palmiers et des montagnes', [50, 60], 'img/covers/oasis.svg'],
        'projet' => ['1523240795612-9a054b0db644', 'Une équipe travaille sur un projet', [50, 50], 'img/covers/projet.svg'],
    ];

    public function __construct(
        private readonly Packages $assets,
        #[Autowire('%kernel.project_dir%/public')] private readonly string $public,
    ) {
    }

    /** Photo du catalogue, recadrée en largeur x hauteur (pixels CSS). */
    public function photo(string $cle, int $largeur = 1200, ?int $hauteur = null, ?string $alt = null): Photo
    {
        if (!isset(self::CATALOGUE[$cle])) {
            $cle = 'projet';
        }
        [$id, $texte, [$x, $y], $secours] = self::CATALOGUE[$cle];
        $alt ??= $texte;
        $position = $x.'% '.$y.'%';
        $secours = null === $secours ? null : $this->assets->getUrl($secours);

        $local = self::DOSSIER.'/'.$cle.'.jpg';
        if (is_file($this->public.'/'.$local)) {
            return new Photo($this->assets->getUrl($local), $alt, $position, null, $secours);
        }

        return new Photo(
            $this->enLigne($id, $largeur, $hauteur, $x, $y),
            $alt,
            $position,
            $this->enLigne($id, $largeur * 2, null === $hauteur ? null : $hauteur * 2, $x, $y),
            $secours,
        );
    }

    /**
     * Couverture d'un projet : photo envoyée par l'équipe, sinon photo réelle
     * correspondant à l'ancienne illustration, sinon photo par défaut.
     */
    public function couverture(Projet $projet, int $largeur = 800, ?int $hauteur = 500): Photo
    {
        $image = $projet->getImage();
        $alt = 'Photo du projet « '.$projet->getTitre().' »';

        if (null === $image || '' === $image) {
            return $this->photo('projet', $largeur, $hauteur, $alt);
        }

        if (str_starts_with($image, 'img/covers/')) {
            $cle = pathinfo($image, \PATHINFO_FILENAME);

            return isset(self::CATALOGUE[$cle])
                ? $this->photo($cle, $largeur, $hauteur, $alt)
                : new Photo($this->assets->getUrl($image), $alt);
        }

        // Photo envoyée par l'équipe (dossier public/uploads/projets).
        return new Photo(
            $this->assets->getUrl(str_starts_with($image, 'img/') ? $image : 'uploads/projets/'.$image),
            $alt,
            secours: $this->assets->getUrl('img/covers/projet.svg'),
        );
    }

    /** Adresse de téléchargement de la photo, pour la copie locale. */
    public static function source(string $cle, int $largeur = 1600): string
    {
        return 'https://images.unsplash.com/photo-'.self::CATALOGUE[$cle][0].'?'.http_build_query([
            'w' => $largeur,
            'q' => 80,
            'fm' => 'jpg',
            'fit' => 'max',
        ]);
    }

    private function enLigne(string $id, int $largeur, ?int $hauteur, int $x, int $y): string
    {
        $parametres = ['w' => $largeur];
        if (null !== $hauteur) {
            $parametres += ['h' => $hauteur, 'fit' => 'crop', 'crop' => 'focalpoint', 'fp-x' => $x / 100, 'fp-y' => $y / 100];
        }
        $parametres += ['q' => 75, 'auto' => 'format'];

        return 'https://images.unsplash.com/photo-'.$id.'?'.http_build_query($parametres);
    }
}
