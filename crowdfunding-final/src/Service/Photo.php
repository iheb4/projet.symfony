<?php

namespace App\Service;

/**
 * Une photo prête à afficher : adresse, cadrage et illustration de secours.
 * Dans Twig, {{ photo }} affiche directement l'adresse de l'image.
 */
final class Photo implements \Stringable
{
    public function __construct(
        public readonly string $url,
        public readonly string $alt = '',
        /** Cadrage CSS (object-position), utile quand la photo est servie en local. */
        public readonly string $position = '50% 50%',
        /** Version 2x pour les écrans haute densité (photos en ligne seulement). */
        public readonly ?string $url2x = null,
        /** Image locale affichée si la photo en ligne ne charge pas (pas d'internet). */
        public readonly ?string $secours = null,
    ) {
    }

    public function getSrcset(): ?string
    {
        return null === $this->url2x ? null : $this->url.' 1x, '.$this->url2x.' 2x';
    }

    public function __toString(): string
    {
        return $this->url;
    }
}
