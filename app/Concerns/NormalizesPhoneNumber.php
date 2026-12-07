<?php

declare(strict_types=1);

namespace App\Concerns;

trait NormalizesPhoneNumber
{
    /**
     * Normalize Indonesian phone numbers (e.g. +62 812-3456 -> 08123456) for consistent lookup and storage.
     */
    protected function normalizePhone(string $input): string
    {
        $trimmed = trim($input);
        if ($trimmed === '') {
            return '';
        }

        $digitsOnly = preg_replace('/[^\d+]/', '', $trimmed) ?? $trimmed;

        if (str_starts_with($digitsOnly, '+62')) {
            return '0'.substr($digitsOnly, 3);
        }

        if (str_starts_with($digitsOnly, '62') && strlen($digitsOnly) >= 10) {
            return '0'.substr($digitsOnly, 2);
        }

        return ltrim($digitsOnly, '+');
    }
}
