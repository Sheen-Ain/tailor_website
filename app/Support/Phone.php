<?php

namespace App\Support;

class Phone
{
    // Turns 0300 1234567 or +92 300 1234567 into 923001234567 for WhatsApp links
    public static function whatsapp(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '92')) {
            return $digits;
        }

        if (str_starts_with($digits, '0')) {
            return '92' . substr($digits, 1);
        }

        if (strlen($digits) === 10) {
            return '92' . $digits;
        }

        return $digits;
    }
}