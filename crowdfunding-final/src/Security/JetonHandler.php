<?php

namespace App\Security;

use App\Repository\UserRepository;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

/** Vérifie le jeton « Authorization: Bearer » et retrouve l'utilisateur. */
final class JetonHandler implements AccessTokenHandlerInterface
{
    public function __construct(
        private readonly Jeton $jetons,
        private readonly UserRepository $users,
    ) {
    }

    public function getUserBadgeFrom(#[\SensitiveParameter] string $accessToken): UserBadge
    {
        $contenu = $this->jetons->lire($accessToken);
        $user = null === $contenu ? null : $this->users->find((int) ($contenu['sub'] ?? 0));

        if (null === $user
            || ($contenu['ver'] ?? null) !== $user->getVersionSession()
            || !hash_equals($this->jetons->empreinte($user), (string) ($contenu['mdp'] ?? ''))) {
            throw new BadCredentialsException('Jeton invalide, expiré ou révoqué.');
        }

        return new UserBadge($user->getUserIdentifier(), static fn () => $user);
    }
}
