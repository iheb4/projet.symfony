<?php

namespace App\Service;

use App\Entity\User;
use App\Security\PolitiqueMotDePasse;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Comptes de démonstration : un mot de passe aléatoire et différent par compte,
 * écrit dans un fichier local (hors du dossier public et hors de Git).
 */
final class ComptesDemo
{
    public const EMAILS = [
        'admin@crowdfund.local', 'jury@crowdfund.local', 'walid@crowdfund.local',
        'dev@crowdfund.local', 'karim@crowdfund.local', 'nour@crowdfund.local',
        'bilel@crowdfund.local', 'aziz@crowdfund.local', 'donneur@crowdfund.local',
        'youssef@crowdfund.local', 'ines@crowdfund.local', 'leila@crowdfund.local',
    ];

    public function __construct(
        private readonly UserPasswordHasherInterface $hasher,
        #[Autowire('%app.fichier_comptes%')]
        private readonly string $fichier,
    ) {
    }

    /**
     * Donne un nouveau mot de passe à chaque compte et écrit le fichier.
     * L'appelant enregistre ensuite en base (flush).
     *
     * @param list<User> $utilisateurs
     *
     * @return string chemin du fichier écrit
     */
    public function renouveler(array $utilisateurs): string
    {
        $lignes = ['Comptes de démonstration CrowdFund (fichier privé, ne pas partager)', ''];
        foreach ($utilisateurs as $utilisateur) {
            $motDePasse = PolitiqueMotDePasse::generer();
            $utilisateur->setPassword($this->hasher->hashPassword($utilisateur, $motDePasse));
            $lignes[] = sprintf('%-26s %-16s %s', $utilisateur->getEmail(), $utilisateur->getRoleCode(), $motDePasse);
        }

        if (false === file_put_contents($this->fichier, implode(\PHP_EOL, $lignes).\PHP_EOL)) {
            throw new \RuntimeException('Impossible d’écrire '.$this->fichier);
        }

        return $this->fichier;
    }
}
