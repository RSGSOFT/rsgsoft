<?php

namespace App\Support;

class PhoneNumber
{
    public static function digits(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone) ?? '';
    }

    /**
     * Nine digits are a local Uzbek number; everything else already carries its country code.
     */
    public static function normalize(string $phone): string
    {
        $digits = self::digits($phone);

        return strlen($digits) === 9 ? '+998'.$digits : '+'.$digits;
    }
}
