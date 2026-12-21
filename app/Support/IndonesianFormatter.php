<?php

namespace App\Support;

class IndonesianFormatter
{
    public static function romanMonth(int $month): string
    {
        return match ($month) {
            1 => 'I',
            2 => 'II',
            3 => 'III',
            4 => 'IV',
            5 => 'V',
            6 => 'VI',
            7 => 'VII',
            8 => 'VIII',
            9 => 'IX',
            10 => 'X',
            11 => 'XI',
            12 => 'XII',
            default => (string) $month,
        };
    }

    public static function terbilang(int $number): string
    {
        if ($number < 0) {
            return 'minus '.self::terbilang(abs($number));
        }

        $words = [
            '', 'satu', 'dua', 'tiga', 'empat', 'lima',
            'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas',
        ];

        if ($number === 0) {
            return 'nol';
        }
        if ($number < 12) {
            return $words[$number];
        }
        if ($number < 20) {
            return trim(self::terbilang($number - 10).' belas');
        }
        if ($number < 100) {
            $rem = $number % 10;

            return trim(self::terbilang(intdiv($number, 10)).' puluh'.($rem > 0 ? ' '.self::terbilang($rem) : ''));
        }
        if ($number < 200) {
            $rem = $number - 100;

            return trim('seratus'.($rem > 0 ? ' '.self::terbilang($rem) : ''));
        }
        if ($number < 1000) {
            $rem = $number % 100;

            return trim(self::terbilang(intdiv($number, 100)).' ratus'.($rem > 0 ? ' '.self::terbilang($rem) : ''));
        }
        if ($number < 2000) {
            $rem = $number - 1000;

            return trim('seribu'.($rem > 0 ? ' '.self::terbilang($rem) : ''));
        }
        if ($number < 1000000) {
            $rem = $number % 1000;

            return trim(self::terbilang(intdiv($number, 1000)).' ribu'.($rem > 0 ? ' '.self::terbilang($rem) : ''));
        }
        if ($number < 1000000000) {
            $rem = $number % 1000000;

            return trim(self::terbilang(intdiv($number, 1000000)).' juta'.($rem > 0 ? ' '.self::terbilang($rem) : ''));
        }

        $rem = $number % 1000000000;

        return trim(self::terbilang(intdiv($number, 1000000000)).' miliar'.($rem > 0 ? ' '.self::terbilang($rem) : ''));
    }

    public static function formatRupiahWithWords(int $amount): string
    {
        $formatted = 'Rp'.number_format($amount, 0, ',', '.');
        $words = ucwords(self::terbilang($amount)).' Rupiah';

        return "{$formatted} ({$words})";
    }
}
