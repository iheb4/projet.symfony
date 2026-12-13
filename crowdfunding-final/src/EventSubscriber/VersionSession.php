<?php

namespace App\EventSubscriber;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * Invalidation des sessions : la session retient la « version » du compte à la
 * connexion. Quand la version augmente, toutes les anciennes sessions sont fermées.
 */
final class VersionSession implements EventSubscriberInterface
{
    private const CLE = 'version_session';

    public function __construct(
        private readonly Security $securite,
        private readonly UrlGeneratorInterface $urls,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'memoriser',
            // Juste après le pare-feu (priorité 8).
            KernelEvents::REQUEST => ['verifier', 6],
        ];
    }

    public function memoriser(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        if ('main' === $event->getFirewallName() && $user instanceof User) {
            $event->getRequest()->getSession()->set(self::CLE, $user->getVersionSession());
        }
    }

    public function verifier(RequestEvent $event): void
    {
        $requete = $event->getRequest();
        if (!$event->isMainRequest() || !$requete->hasPreviousSession() || str_starts_with($requete->getPathInfo(), '/api')) {
            return;
        }
        $user = $this->securite->getUser();
        if (!$user instanceof User || (int) $requete->getSession()->get(self::CLE, 0) === $user->getVersionSession()) {
            return;
        }

        $this->securite->logout(false);
        $requete->getSession()->getFlashBag()->add('error', 'Votre session a été fermée. Reconnectez-vous.');
        $event->setResponse(new RedirectResponse($this->urls->generate('app_login')));
    }
}
