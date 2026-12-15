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

    public static function maskEmail(?string $email): string
    {
        if ($email === null || $email === '') {
            return '-';
        }

        $atPosition = strrpos($email, '@');

        if ($atPosition === false) {
            return '***';
        }

        $localPart = substr($email, 0, $atPosition);
        $domain = substr($email, $atPosition);

        return substr($localPart, 0, 1)
            .str_repeat('*', max(3, strlen($localPart) - 1))
            .$domain;
    }

    public static function sanitizeSpreadsheetCell(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return preg_match('/^[=+\-@\t\r\n]/', $value) === 1
            ? "'".$value
            : $value;
    }
}
