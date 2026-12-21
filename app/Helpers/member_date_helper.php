<?php

if (! function_exists('format_member_date')) {
    /**
     * Format a member date stored as either a Unix timestamp or a SQL date.
     */
    function format_member_date(mixed $value, string $format = 'Y/m/d'): string
    {
        if ($value === null || $value === '' || $value === 0 || $value === '0') {
            return '';
        }

        if (is_int($value) || ctype_digit((string) $value)) {
            return date($format, (int) $value);
        }

        $timestamp = strtotime((string) $value);

        return $timestamp === false ? '' : date($format, $timestamp);
    }
}
