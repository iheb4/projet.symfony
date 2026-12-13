<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Jetons JWT signés en HS256, valables une heure.
 * La clé de signature est aléatoire et propre à l'installation (var/jwt.secret).
 */
final class Jeton
{
    public const DUREE = 3600;

    public function __construct(
        #[Autowire('%kernel.project_dir%/var/jwt.secret')]
        private readonly string $fichierCle,
    ) {
    }

    public function creer(User $user, ?int $maintenant = null): string
    {
        $maintenant ??= time();
        $contenu = $this->encoder(['alg' => 'HS256', 'typ' => 'JWT']).'.'.$this->encoder([
            'sub' => $user->getId(),
            'ver' => $user->getVersionSession(),
            'mdp' => $this->empreinte($user),
            'iat' => $maintenant,
            'exp' => $maintenant + self::DUREE,
        ]);

        return $contenu.'.'.$this->signer($contenu);
    }

    /** @return array<string, mixed>|null contenu du jeton, ou null s'il est falsifié ou expiré */
    public function lire(string $jeton): ?array
    {
        $parties = explode('.', $jeton);
        if (3 !== \count($parties) || !hash_equals($this->signer($parties[0].'.'.$parties[1]), $parties[2])) {
            return null;
        }
        $entete = json_decode((string) base64_decode(strtr($parties[0], '-_', '+/')), true);
        $contenu = json_decode((string) base64_decode(strtr($parties[1], '-_', '+/')), true);
        if ('HS256' !== ($entete['alg'] ?? null) || !\is_array($contenu) || ($contenu['exp'] ?? 0) <= time()) {
            return null;
        }

        return $contenu;
    }

    /** Change avec le mot de passe : un nouveau mot de passe annule les anciens jetons. */
    public function empreinte(User $user): string
    {
        return substr(hash_hmac('sha256', (string) $user->getPassword(), $this->cle()), 0, 16);
    }

    private function signer(string $contenu): string
    {
        return rtrim(strtr(base64_encode(hash_hmac('sha256', $contenu, $this->cle(), true)), '+/', '-_'), '=');
    }

    private function encoder(array $donnees): string
    {
        return rtrim(strtr(base64_encode(json_encode($donnees, \JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
    }

    private function cle(): string
    {
        if (!is_file($this->fichierCle)) {
            if (!is_dir(\dirname($this->fichierCle))) {
                mkdir(\dirname($this->fichierCle), 0700, true);
            }
            file_put_contents($this->fichierCle, bin2hex(random_bytes(32)), \LOCK_EX);
        }
        $cle = trim((string) file_get_contents($this->fichierCle));
        if (\strlen($cle) < 64) {
            throw new \RuntimeException('Clé de signature invalide : supprimez '.$this->fichierCle);
        }

        return $cle;
    }
}
