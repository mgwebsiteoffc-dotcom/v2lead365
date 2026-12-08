<?php

namespace App\Support;

/** Indian-style amount in words for invoices ("Twelve Thousand Three Hundred Forty-Five Rupees Only"). */
final class NumberToWords
{
    private const ONES = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    private const TENS = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    public static function inr(float $amount): string
    {
        $amount = round($amount, 2);
        $rupees = (int) floor($amount);
        $paise = (int) round(($amount - $rupees) * 100);

        $text = $rupees > 0 ? self::convert($rupees) . ' Rupees' : 'Zero Rupees';
        if ($paise > 0) {
            $text .= ' and ' . self::convert($paise) . ' Paise';
        }

        return $text . ' Only';
    }

    public static function convert(int $number): string
    {
        if ($number === 0) {
            return 'Zero';
        }

        $parts = [];

        $crores = intdiv($number, 10000000);
        if ($crores > 0) {
            $parts[] = self::convert($crores) . ' Crore';
            $number %= 10000000;
        }

        $lakhs = intdiv($number, 100000);
        if ($lakhs > 0) {
            $parts[] = self::convert($lakhs) . ' Lakh';
            $number %= 100000;
        }

        $thousands = intdiv($number, 1000);
        if ($thousands > 0) {
            $parts[] = self::convert($thousands) . ' Thousand';
            $number %= 1000;
        }

        $hundreds = intdiv($number, 100);
        if ($hundreds > 0) {
            $parts[] = self::convert($hundreds) . ' Hundred';
            $number %= 100;
        }

        if ($number > 0) {
            if ($number < 20) {
                $parts[] = self::ONES[$number];
            } else {
                $parts[] = trim(self::TENS[intdiv($number, 10)] . ' ' . self::ONES[$number % 10]);
            }
        }

        return implode(' ', $parts);
    }
}
