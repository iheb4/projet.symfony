<?php

namespace App\Enum;

/**
 * Énumération « typeSubvention » du diagramme de classes : crédit ou gratuit.
 */
enum TypeSubvention: string
{
    case CREDIT = 'credit';
    case GRATUIT = 'gratuit';

    public function label(): string
    {
        return match ($this) {
            self::CREDIT => 'Crédit',
            self::GRATUIT => 'Don gratuit',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::CREDIT => 'L’équipe vous rembourse par des règlements.',
            self::GRATUIT => 'Vous soutenez le projet sans remboursement.',
        };
    }
}
