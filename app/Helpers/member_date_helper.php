<?php

if (! function_exists('mdarc_membership_year')) {
    /**
     * MDARC membership year. Per the bylaws, a membership year ends on
     * January 31 of the following calendar year, so January still belongs
     * to the previous membership year.
     */
    function mdarc_membership_year(?\DateTimeInterface $now = null): int
    {
        $now = $now ?? \CodeIgniter\I18n\Time::now('America/Los_Angeles');
        $calendarYear = (int) $now->format('Y');
        $month = (int) $now->format('n');

        return ($month === 1) ? ($calendarYear - 1) : $calendarYear;
    }
}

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
