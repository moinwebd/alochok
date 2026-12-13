<?php

namespace App\Support;

/**
 * One canonical form for manual bKash/Nagad transaction IDs, so
 * "abc-123", " ABC 123 " and "ABC123" are the SAME transaction
 * everywhere: validation, storage and the DB unique index (H2).
 */
class TrxId
{
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $normalized = strtoupper(preg_replace('/[\s\-]+/', '', trim($value)) ?? '');

        return $normalized === '' ? null : $normalized;
    }
}
