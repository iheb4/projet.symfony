<?php

namespace App\EventSubscriber;

use App\Security\VerrouConnexion;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Event\CheckPassportEvent;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/** Applique le blocage temporaire au formulaire de connexion. */
final class LimiteConnexion implements EventSubscriberInterface
{
    public function __construct(
        private readonly VerrouConnexion $verrou,
        private readonly RequestStack $requetes,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            // Avant la vérification du mot de passe.
            CheckPassportEvent::class => ['verifier', 2048],
            LoginFailureEvent::class => 'compterEchec',
            LoginSuccessEvent::class => 'oublierEchecs',
        ];
    }

    public function verifier(CheckPassportEvent $event): void
    {
        $email = $this->email($event->getPassport());
        if (null !== $email && $this->verrou->estBloque($email, $this->ip())) {
            throw new CustomUserMessageAuthenticationException(VerrouConnexion::MESSAGE);
        }
    }

    public function compterEchec(LoginFailureEvent $event): void
    {
        // Les jetons de l'API ne sont pas des essais de mot de passe ; un essai déjà bloqué ne prolonge rien.
        if ('main' !== $event->getFirewallName() || VerrouConnexion::MESSAGE === $event->getException()->getMessageKey()) {
            return;
        }
        $email = $this->email($event->getPassport());
        if (null !== $email) {
            $this->verrou->compterEchec($email, $this->ip());
        }
    }

    public function oublierEchecs(LoginSuccessEvent $event): void
    {
        $email = $this->email($event->getPassport());
        if ('main' === $event->getFirewallName() && null !== $email) {
            $this->verrou->oublier($email);
        }
    }

    private function email(?Passport $passport): ?string
    {
        return $passport?->hasBadge(UserBadge::class) ? $passport->getBadge(UserBadge::class)->getUserIdentifier() : null;
    }

    private function ip(): string
    {
        return (string) $this->requetes->getMainRequest()?->getClientIp();
    }
}
