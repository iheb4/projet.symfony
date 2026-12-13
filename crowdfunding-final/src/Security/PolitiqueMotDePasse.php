<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/** Règle unique pour les mots de passe : inscription, changement et comptes générés. */
final class PolitiqueMotDePasse
{
    public const LONGUEUR_MINIMALE = 12;

    public const AIDE = '12 caractères minimum, avec une majuscule, une minuscule, un chiffre et un symbole.';

    private const MOTS_INTERDITS = [
        'password', 'passw0rd', 'motdepasse', 'azerty', 'qwerty', '123456', 'abcdef',
        'demo', 'admin', 'welcome', 'bienvenue', 'crowdfund', 'symfony', 'tunisie',
    ];

    /** @return list<NotBlank|Length|Callback> */
    public static function contraintes(?User $utilisateur = null): array
    {
        return [
            new NotBlank(message: 'Choisissez un mot de passe.'),
            new Length(min: self::LONGUEUR_MINIMALE, max: 4096, minMessage: 'Au moins {{ limit }} caractères.'),
            new Callback(static function (mixed $valeur, ExecutionContextInterface $contexte) use ($utilisateur): void {
                // À l'inscription, l'utilisateur est la donnée du formulaire.
                $donnees = $contexte->getRoot()->getData();
                $personne = $utilisateur ?? ($donnees instanceof User ? $donnees : null);

                foreach (self::erreurs((string) $valeur, $personne) as $erreur) {
                    $contexte->addViolation($erreur);
                }
            }),
        ];
    }

    /** @return list<string> Problèmes trouvés (hors longueur). */
    public static function erreurs(string $motDePasse, ?User $utilisateur = null): array
    {
        if ('' === $motDePasse) {
            return [];
        }

        $erreurs = [];
        if (!preg_match('/\p{Lu}/u', $motDePasse) || !preg_match('/\p{Ll}/u', $motDePasse)
            || !preg_match('/\d/', $motDePasse) || !preg_match('/[^\p{L}\d]/u', $motDePasse)) {
            $erreurs[] = 'Ajoutez une majuscule, une minuscule, un chiffre et un symbole.';
        }

        $minuscules = mb_strtolower($motDePasse);
        foreach (self::MOTS_INTERDITS as $mot) {
            if (str_contains($minuscules, $mot)) {
                $erreurs[] = 'Ce mot de passe contient un mot ou une suite trop courante.';
                break;
            }
        }

        if (null !== $utilisateur) {
            $personnels = [
                $utilisateur->getPrenom(),
                $utilisateur->getNom(),
                strstr((string) $utilisateur->getEmail(), '@', true),
            ];
            foreach ($personnels as $mot) {
                if (mb_strlen((string) $mot) >= 3 && str_contains($minuscules, mb_strtolower((string) $mot))) {
                    $erreurs[] = 'N’utilisez pas votre nom ni votre adresse e-mail.';
                    break;
                }
            }
        }

        return $erreurs;
    }

    /** Mot de passe aléatoire, sans caractères faciles à confondre (0/O, 1/l/I). */
    public static function generer(int $longueur = 16): string
    {
        $familles = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnpqrstuvwxyz', '23456789', '!@#%*+-?='];
        $tous = implode('', $familles);

        do {
            $caracteres = array_map(static fn (string $f) => $f[random_int(0, \strlen($f) - 1)], $familles);
            while (\count($caracteres) < $longueur) {
                $caracteres[] = $tous[random_int(0, \strlen($tous) - 1)];
            }
            // Mélange avec un générateur sûr (str_shuffle ne l'est pas).
            for ($i = \count($caracteres) - 1; $i > 0; --$i) {
                $j = random_int(0, $i);
                [$caracteres[$i], $caracteres[$j]] = [$caracteres[$j], $caracteres[$i]];
            }
            $motDePasse = implode('', $caracteres);
        } while ([] !== self::erreurs($motDePasse));

        return $motDePasse;
    }
}
