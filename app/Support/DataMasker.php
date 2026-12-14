<?php

namespace App\Support;

class DataMasker
{
    public static function mask(?string $value): string
    {
        $number = preg_replace('/[\s-]+/', '', $value ?? '');

        if ($number === null || $number === '') {
            return '-';
        }

        $prefix = '';
        if (str_starts_with($number, '+62')) {
            $prefix = '+62';
            $number = substr($number, 3);
        }

        $length = strlen($number);

        if ($length < 8) {
            return $prefix.str_repeat('*', max(4, $length));
        }

        if ($length < 9) {
            return $prefix.substr($number, 0, 2)
                .str_repeat('*', max(4, $length - 4))
                .substr($number, -2);
        }

        return $prefix.substr($number, 0, 4)
            .str_repeat('*', max(4, $length - 8))
            .substr($number, -4);
    }
}
