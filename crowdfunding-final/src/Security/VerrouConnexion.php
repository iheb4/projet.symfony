<?php

namespace App\Security;

use Psr\Cache\CacheItemPoolInterface;

/**
 * Blocage temporaire : 5 mots de passe faux bloquent le compte 15 minutes
 * (quelle que soit l'adresse), et 25 échecs bloquent une adresse.
 * La même règle sert au formulaire web et à l'API.
 */
final class VerrouConnexion
{
    public const ESSAIS_PAR_COMPTE = 5;
    public const ESSAIS_PAR_ADRESSE = 25;
    public const DUREE = 900;
    public const MESSAGE = 'Trop de tentatives. Réessayez dans 15 minutes.';

    public function __construct(private readonly CacheItemPoolInterface $cache)
    {
    }

    public function estBloque(string $email, string $ip): bool
    {
        foreach ($this->compteurs($email, $ip) as $cle => $maximum) {
            if ((int) $this->cache->getItem($cle)->get() >= $maximum) {
                return true;
            }
        }

        return false;
    }

    public function compterEchec(string $email, string $ip): void
    {
        foreach (array_keys($this->compteurs($email, $ip)) as $cle) {
            $item = $this->cache->getItem($cle);
            $item->set((int) $item->get() + 1)->expiresAfter(self::DUREE);
            $this->cache->save($item);
        }
    }

    /** Après une connexion réussie, le compteur du compte repart de zéro. */
    public function oublier(string $email): void
    {
        $this->cache->deleteItem($this->cleCompte($email));
    }

    /** @return array<string, int> clé de cache => nombre d'échecs autorisés */
    private function compteurs(string $email, string $ip): array
    {
        return [
            $this->cleCompte($email) => self::ESSAIS_PAR_COMPTE,
            'connexion_adresse_'.hash('sha256', $ip) => self::ESSAIS_PAR_ADRESSE,
        ];
    }

    private function cleCompte(string $email): string
    {
        return 'connexion_compte_'.hash('sha256', mb_strtolower(trim($email)));
    }
}
