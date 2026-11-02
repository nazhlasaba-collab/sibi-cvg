<?php

namespace App\Support;

class SpanishNumber
{
    private const UNDER_THIRTY = [
        0 => 'cero', 1 => 'uno', 2 => 'dos', 3 => 'tres', 4 => 'cuatro',
        5 => 'cinco', 6 => 'seis', 7 => 'siete', 8 => 'ocho', 9 => 'nueve',
        10 => 'diez', 11 => 'once', 12 => 'doce', 13 => 'trece', 14 => 'catorce',
        15 => 'quince', 16 => 'dieciséis', 17 => 'diecisiete', 18 => 'dieciocho',
        19 => 'diecinueve', 20 => 'veinte', 21 => 'veintiuno', 22 => 'veintidós',
        23 => 'veintitrés', 24 => 'veinticuatro', 25 => 'veinticinco', 26 => 'veintiséis',
        27 => 'veintisiete', 28 => 'veintiocho', 29 => 'veintinueve',
    ];

    private const TENS = [
        3 => 'treinta', 4 => 'cuarenta', 5 => 'cincuenta', 6 => 'sesenta',
        7 => 'setenta', 8 => 'ochenta', 9 => 'noventa',
    ];

    private const HUNDREDS = [
        1 => 'ciento', 2 => 'doscientos', 3 => 'trescientos', 4 => 'cuatrocientos',
        5 => 'quinientos', 6 => 'seiscientos', 7 => 'setecientos', 8 => 'ochocientos',
        9 => 'novecientos',
    ];

    public static function cardinal(int $number, bool $apocope = false): string
    {
        $words = self::belowMillion(abs($number));

        if ($apocope) {
            if (str_ends_with($words, 'veintiuno')) {
                $words = substr($words, 0, -9) . 'veintiún';
            } elseif (str_ends_with($words, 'uno')) {
                $words = substr($words, 0, -3) . 'un';
            }
        }

        return $number < 0 ? 'menos ' . $words : $words;
    }

    public static function meters(float $area): array
    {
        $scaled = (int) round(abs($area) * 100);
        $whole = intdiv($scaled, 100);
        $cents = $scaled % 100;

        $words = mb_strtoupper(self::cardinal($whole), 'UTF-8');
        if ($cents > 0) {
            $words .= ' CON ' . mb_strtoupper(self::cardinal($cents), 'UTF-8');
        }
        $words .= ' METROS CUADRADOS';

        return [$words, number_format($whole + ($cents / 100), 2, ',', '.')];
    }

    /**
     * @return array{0: string, 1: string} palabras y cifra con tres decimales
     */
    public static function bolivares(float $amount): array
    {
        $scaled = (int) round(abs($amount) * 1000);
        $whole = intdiv($scaled, 1000);
        $milesimas = $scaled % 1000;

        $words = mb_strtoupper(self::cardinal($whole, true), 'UTF-8');
        $words .= $whole === 1 ? ' BOLÍVAR' : ' BOLÍVARES';

        if ($milesimas > 0) {
            $fraction = mb_strtoupper(self::cardinal($milesimas), 'UTF-8');
            $words .= ' CON ' . $fraction . ($milesimas === 1 ? ' MILÉSIMA' : ' MILÉSIMAS');
        }

        return [$words, number_format($whole + ($milesimas / 1000), 3, ',', '.')];
    }

    private static function belowMillion(int $number): string
    {
        if ($number < 1000) {
            return self::belowThousand($number);
        }

        $thousands = intdiv($number, 1000);
        $rest = $number % 1000;
        $words = $thousands === 1
            ? 'mil'
            : self::belowThousand($thousands, true) . ' mil';

        if ($rest > 0) {
            $words .= ' ' . self::belowThousand($rest);
        }

        return $words;
    }

    private static function belowThousand(int $number, bool $apocope = false): string
    {
        if ($number < 30) {
            if ($apocope && $number === 1) {
                return 'un';
            }
            if ($apocope && $number === 21) {
                return 'veintiún';
            }

            return self::UNDER_THIRTY[$number];
        }

        if ($number < 100) {
            $ten = self::TENS[intdiv($number, 10)];
            $unit = $number % 10;

            if ($unit === 0) {
                return $ten;
            }

            $unitWord = self::UNDER_THIRTY[$unit];
            if ($apocope && $unit === 1) {
                $unitWord = 'un';
            }

            return $ten . ' y ' . $unitWord;
        }

        if ($number === 100) {
            return 'cien';
        }

        $hundred = self::HUNDREDS[intdiv($number, 100)];
        $rest = $number % 100;

        if ($rest === 0) {
            return $hundred;
        }

        return $hundred . ' ' . self::belowThousand($rest, $apocope);
    }
}
