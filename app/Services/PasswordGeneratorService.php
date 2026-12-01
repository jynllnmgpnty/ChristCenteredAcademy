<?php

namespace App\Services;

class PasswordGeneratorService
{
    /**
     * Generate a cryptographically secure random temporary password.
     * Guaranteed to be at least 12 characters long with mixed case, digits, and special characters.
     *
     * @param int $length Minimum length of the password (default: 14)
     * @return string
     */
    public static function generate(int $length = 14): string
    {
        $length = max(12, $length);

        $uppercase = 'ABCDEFGHJKLMNPQRSTUVWXYZ'; // Excluded confusing chars like I, O
        $lowercase = 'abcdefghijkmnpqrstuvwxyz'; // Excluded confusing chars like l, o
        $numbers   = '23456789';                 // Excluded confusing 0, 1
        $symbols   = '!@#$%&*?_-';

        // Ensure at least 2 characters from each character set
        $passwordChars = [
            $uppercase[random_int(0, strlen($uppercase) - 1)],
            $uppercase[random_int(0, strlen($uppercase) - 1)],
            $lowercase[random_int(0, strlen($lowercase) - 1)],
            $lowercase[random_int(0, strlen($lowercase) - 1)],
            $numbers[random_int(0, strlen($numbers) - 1)],
            $numbers[random_int(0, strlen($numbers) - 1)],
            $symbols[random_int(0, strlen($symbols) - 1)],
            $symbols[random_int(0, strlen($symbols) - 1)],
        ];

        // Fill the remaining length with the combined pool
        $allPool = $uppercase . $lowercase . $numbers . $symbols;
        $allPoolLength = strlen($allPool);

        while (count($passwordChars) < $length) {
            $passwordChars[] = $allPool[random_int(0, $allPoolLength - 1)];
        }

        // Cryptographically shuffle the password characters using Fisher-Yates
        for ($i = count($passwordChars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            $tmp = $passwordChars[$i];
            $passwordChars[$i] = $passwordChars[$j];
            $passwordChars[$j] = $tmp;
        }

        return implode('', $passwordChars);
    }
}
