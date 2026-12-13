<?php

namespace App\Enum;

enum MethodePaiement: string
{
    case CARTE = 'carte';
    case E_DINAR = 'e_dinar';
    case D17 = 'd17';
    case VIREMENT = 'virement';

    public function label(): string
    {
        return match ($this) {
            self::CARTE => 'Carte bancaire',
            self::E_DINAR => 'e-Dinar',
            self::D17 => 'D17',
            self::VIREMENT => 'Virement',
        };
    }
}
