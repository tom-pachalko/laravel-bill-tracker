<?php

namespace App\Enums;

enum Currency: string
{
    case Pln = 'PLN';
    case Eur = 'EUR';
    case Usd = 'USD';

    /**
     * Foreign currencies that need an NBP rate to PLN.
     *
     * @return list<self>
     */
    public static function foreign(): array
    {
        return [
            self::Eur,
            self::Usd,
        ];
    }
}
