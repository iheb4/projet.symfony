<?php

namespace App\Enum;

/**
 * Cycle de vie d'un projet (attribut « status » du diagramme de classes).
 *
 * BROUILLON → EN_ATTENTE → APPROUVE → FINANCE
 *                       ↘ REJETE (modifiable puis re-soumis)
 * APPROUVE / FINANCE → CLOTURE
 */
enum StatutProjet: string
{
    case BROUILLON = 'brouillon';
    case EN_ATTENTE = 'en_attente';
    case APPROUVE = 'approuve';
    case REJETE = 'rejete';
    case FINANCE = 'finance';
    case CLOTURE = 'cloture';

    public function label(): string
    {
        return match ($this) {
            self::BROUILLON => 'Brouillon',
            self::EN_ATTENTE => 'En attente du jury',
            self::APPROUVE => 'Collecte en cours',
            self::REJETE => 'Refusé',
            self::FINANCE => 'Objectif atteint',
            self::CLOTURE => 'Clôturé',
        };
    }

    /** Classe CSS de la pastille de statut. */
    public function couleur(): string
    {
        return match ($this) {
            self::BROUILLON => 'neutral',
            self::EN_ATTENTE => 'warning',
            self::APPROUVE => 'primary',
            self::REJETE => 'danger',
            self::FINANCE => 'success',
            self::CLOTURE => 'neutral',
        };
    }

    public function estModifiable(): bool
    {
        return self::BROUILLON === $this || self::REJETE === $this;
    }
}
