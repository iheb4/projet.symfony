<?php

namespace App\EventSubscriber;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/** En-têtes HTTP de protection ajoutés à toutes les réponses. */
final class EnTetesSecurite implements EventSubscriberInterface
{
    public function __construct(private readonly Security $securite)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::RESPONSE => 'ajouter'];
    }

    public function ajouter(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $entetes = $event->getResponse()->headers;
        $entetes->set('X-Content-Type-Options', 'nosniff');
        $entetes->set('X-Frame-Options', 'DENY');
        $entetes->set('Referrer-Policy', 'same-origin');

        // Les pages vues en étant connecté ne sont pas gardées par le navigateur :
        // après la déconnexion, le bouton « retour » ne montre plus rien.
        if (null !== $this->securite->getUser()) {
            $entetes->set('Cache-Control', 'no-store, private');
        }
    }
}
