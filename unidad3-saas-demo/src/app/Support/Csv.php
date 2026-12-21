<?php

namespace App\Support;

final class Csv
{
    /**
     * Neutralize spreadsheet formula injection in user-provided cells.
     */
    public static function safe(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^\s*[=+\-@]/', $value) ? "'".$value : $value;
    }
}
