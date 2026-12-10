<?php

namespace App\Support;

use Money\Currencies\ISOCurrencies;
use Money\Currency;
use Money\Formatter\DecimalMoneyFormatter;
use Money\Money;
use Money\Parser\DecimalMoneyParser;

final class MoneyFactory
{
    private static ?ISOCurrencies $currencies = null;

    private static ?DecimalMoneyParser $parser = null;

    private static ?DecimalMoneyFormatter $formatter = null;

    public static function of(string $amount, string $currency): Money
    {
        return self::parser()->parse($amount, new Currency($currency));
    }

    public static function zero(string $currency = 'PLN'): Money
    {
        return self::of('0.00', $currency);
    }

    public static function format(Money $money): string
    {
        return self::formatter()->format($money);
    }

    public static function redenominate(Money $money, string $currency): Money
    {
        return new Money($money->getAmount(), new Currency($currency));
    }

    private static function currencies(): ISOCurrencies
    {
        return self::$currencies ??= new ISOCurrencies();
    }

    private static function parser(): DecimalMoneyParser
    {
        return self::$parser ??= new DecimalMoneyParser(self::currencies());
    }

    private static function formatter(): DecimalMoneyFormatter
    {
        return self::$formatter ??= new DecimalMoneyFormatter(self::currencies());
    }
}
