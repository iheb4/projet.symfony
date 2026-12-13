<?php

namespace App\Service;

/**
 * Les montants sont stockés en DECIMAL(12,2). Pour éviter les erreurs
 * d'arrondi des flottants, tous les calculs se font en millimes entiers.
 */
final class Money
{
    public static function toCents(string|float|int|null $montant): int
    {
        return (int) round(((float) $montant) * 100);
    }

    public static function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    public static function format(string|float|int|null $montant): string
    {
        $valeur = (float) $montant;
        $decimales = abs($valeur - round($valeur)) < 0.005 ? 0 : 2;

        return number_format($valeur, $decimales, ',', "\u{202F}")."\u{00A0}TND";
    }
}
