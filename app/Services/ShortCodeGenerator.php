<?php

namespace App\Services;

use InvalidArgumentException;

class ShortCodeGenerator
{
    private const ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';

    public function generate(int $length = 8): string
    {
        if ($length < 1) {
            throw new InvalidArgumentException('Short-code length must be at least one character.');
        }

        $lastIndex = strlen(self::ALPHABET) - 1;
        $code = '';

        for ($position = 0; $position < $length; $position++) {
            $code .= self::ALPHABET[random_int(0, $lastIndex)];
        }

        return $code;
    }
}
