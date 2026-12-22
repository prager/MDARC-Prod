<?php

namespace App\Libraries;

/**
 * Pricing and field checks for the public Join MDARC form.
 * Amounts are integer cents so the Stripe charge matches the quoted lines.
 */
final class JoinQuote
{
    public const TYPE_INDIVIDUAL = 1;
    public const TYPE_PRIMARY = 2;
    public const TYPE_SPOUSE = 3;
    public const TYPE_ADDITIONAL = 4;
    public const TYPE_STUDENT = 5;

    /**
     * @param array<string, mixed> $post
     * @param list<string> $licenses
     * @return array{ok: bool, errors: list<string>, member: array<string, mixed>, quote: array<string, mixed>}
     */
    public static function application(array $post, array $licenses, int $month, int $year): array
    {
        $errors = [];
        $fname = self::text($post['fname'] ?? '');
        $lname = self::text($post['lname'] ?? '');
        $callsign = strtoupper(self::text($post['callsign'] ?? ''));
        $email = strtolower(self::text($post['email'] ?? ''));
        $address = self::text($post['address'] ?? '');
        $city = self::text($post['city'] ?? '');
        $state = strtoupper(self::text($post['state'] ?? ''));
        $zip = self::text($post['zip'] ?? '');
        $license = self::text($post['sel_lic'] ?? '');
        $typeId = (int) ($post['mem_types'] ?? 0);

        self::requireLength($errors, 'First name', $fname, 1, 24);
        self::requireLength($errors, 'Last name', $lname, 1, 17);
        self::requireLength($errors, 'Callsign', $callsign, 1, 8);
        self::requireLength($errors, 'Street address', $address, 1, 28);
        self::requireLength($errors, 'City', $city, 1, 15);
        self::requireLength($errors, 'ZIP code', $zip, 5, 10);
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 75) {
            $errors[] = 'Enter a valid email address.';
        }
        if (! preg_match('/\A[A-Z]{2}\z/', $state)) {
            $errors[] = 'Choose a state.';
        }
        if (! in_array($license, $licenses, true) || strlen($license) > 13) {
            $errors[] = 'Choose a license type.';
        }
        if (! in_array($typeId, [self::TYPE_INDIVIDUAL, self::TYPE_STUDENT], true)) {
            $errors[] = 'Choose an individual or student membership.';
        }

        $cell = self::phone($post['w_phone'] ?? '', 17);
        $home = self::phone($post['h_phone'] ?? '', 12);
        if ($cell === false) {
            $errors[] = 'Cell phone must be a 10-digit number, or left blank.';
        }
        if ($home === false) {
            $errors[] = 'Home phone must be a 10-digit number, or left blank.';
        }

        $donation = self::donationAmount((string) ($post['donamnt'] ?? $post['mdarc_donation'] ?? '0'), 'MDARC donation', $errors);
        $repeaterDonation = self::donationAmount((string) ($post['repamnt'] ?? $post['repeater'] ?? '0'), 'Repeater donation', $errors);

        $carrier = ($post['carrier'] ?? '') === 'add_carrier';
        $comment = self::comment($post);
        if (strlen($comment) > 248) {
            $errors[] = 'The "how did you hear about MDARC" note is too long.';
        }

        $quote = self::quote($typeId, $month, $carrier, $donation, $year, $repeaterDonation);

        return [
            'ok' => $errors === [],
            'errors' => $errors,
            'member' => [
                'fname' => $fname,
                'lname' => $lname,
                'callsign' => $callsign,
                'email' => $email,
                'address' => $address,
                'city' => $city,
                'state' => $state,
                'zip' => $zip,
                'license' => $license,
                'id_mem_types' => $typeId,
                'mem_type' => $typeId === self::TYPE_STUDENT ? 'Student' : 'Individual',
                'w_phone' => $cell === false ? '' : $cell,
                'h_phone' => $home === false ? '' : $home,
                'arrl_mem' => isset($post['arrl']) ? 'TRUE' : 'FALSE',
                'mem_card' => isset($post['mem_card']) ? 'TRUE' : 'FALSE',
                'hard_news' => $carrier ? 'TRUE' : 'FALSE',
                'hard_dir' => 'FALSE',
                'ok_mem_dir' => 'TRUE',
                'comment' => $comment,
                'cur_year' => 0,
                'paym_date' => 0,
                'pay_date' => '',
                'mem_since' => (string) $year,
                'mem_date' => time(),
                'timestamp' => time(),
                'update_type' => 'Public join',
                'id_users' => 0,
                'usr_type' => 0,
                'parent_primary' => 0,
            ],
            'quote' => $quote,
        ];
    }

    /**
     * One family member living at the primary member's address.
     *
     * @param array<string, mixed> $post
     * @param list<string> $licenses
     * @return array{ok: bool, errors: list<string>, add_another: bool, member: array<string, mixed>}
     */
    public static function family(array $post, array $licenses): array
    {
        $errors = [];
        $fname = self::text($post['fname'] ?? '');
        $lname = self::text($post['lname'] ?? '');
        $callsign = strtoupper(self::text($post['callsign'] ?? ''));
        $email = strtolower(self::text($post['email'] ?? ''));
        $license = self::text($post['sel_lic'] ?? '');
        $typeId = (int) ($post['mem_types'] ?? 0);
        $comment = self::text($post['comment'] ?? '');

        self::requireLength($errors, 'First name', $fname, 1, 24);
        self::requireLength($errors, 'Last name', $lname, 1, 17);
        self::requireLength($errors, 'Callsign', $callsign, 1, 8);
        if (! in_array($license, $licenses, true) || strlen($license) > 13) {
            $errors[] = 'Choose a license type.';
        }
        if (! in_array($typeId, [self::TYPE_SPOUSE, self::TYPE_ADDITIONAL], true)) {
            $errors[] = 'Choose spouse or additional for the family member.';
        }
        if ($email !== '' && (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 75)) {
            $errors[] = 'Enter a valid email address, or leave it blank.';
        }
        if (strlen($comment) > 248) {
            $errors[] = 'The comment is too long.';
        }

        $cell = self::phone($post['w_phone'] ?? '', 17);
        $home = self::phone($post['h_phone'] ?? '', 12);
        if ($cell === false) {
            $errors[] = 'Cell phone must be a 10-digit number, or left blank.';
        }
        if ($home === false) {
            $errors[] = 'Home phone must be a 10-digit number, or left blank.';
        }

        return [
            'ok' => $errors === [],
            'errors' => $errors,
            'add_another' => ($post['add_fam'] ?? '') === 'add_fam',
            'member' => [
                'fname' => $fname,
                'lname' => $lname,
                'callsign' => $callsign,
                'email' => $email,
                'license' => $license,
                'id_mem_types' => $typeId,
                'mem_type' => $typeId === self::TYPE_SPOUSE ? 'Spouse' : 'Additional',
                'w_phone' => $cell === false ? '' : $cell,
                'h_phone' => $home === false ? '' : $home,
                'arrl_mem' => isset($post['arrl']) ? 'TRUE' : 'FALSE',
                'comment' => $comment,
            ],
        ];
    }

    /**
     * @return array{total_cents: int, for_year: int, items: list<array{id_payaction: int, amount_cents: int, label: string}>}
     */
    public static function quote(int $memberTypeId, int $month, bool $carrier, float $donation, int $year, float $repeaterDonation = 0): array
    {
        $items = [];
        if ($memberTypeId === self::TYPE_STUDENT) {
            $items[] = ['id_payaction' => 16, 'amount_cents' => 1500, 'label' => 'Student membership'];
            $forYear = $year;
        } elseif ($month >= 10) {
            $items[] = ['id_payaction' => 2, 'amount_cents' => 4500, 'label' => 'New membership (balance of this year and all of next year)'];
            $forYear = $year + 1;
        } else {
            $items[] = ['id_payaction' => 11, 'amount_cents' => 3000, 'label' => 'New membership (current year)'];
            $forYear = $year;
        }

        if ($carrier) {
            $items[] = ['id_payaction' => 10, 'amount_cents' => 1800, 'label' => 'Carrier copy'];
        }

        $donationCents = (int) round($donation * 100);
        if ($donationCents > 0) {
            $items[] = ['id_payaction' => 7, 'amount_cents' => $donationCents, 'label' => 'MDARC donation'];
        }

        $repeaterCents = (int) round($repeaterDonation * 100);
        if ($repeaterCents > 0) {
            $items[] = ['id_payaction' => 5, 'amount_cents' => $repeaterCents, 'label' => 'Repeater donation'];
        }

        return [
            'total_cents' => array_sum(array_column($items, 'amount_cents')),
            'for_year' => $forYear,
            'items' => $items,
        ];
    }

    /**
     * Split a saved quote into the three amounts shown on the receipt.
     *
     * @param list<array{id_payaction?: int, amount_cents?: int}> $items
     * @return array{dues_cents: int, donation_cents: int, repeater_cents: int, carrier_cents: int, total_cents: int}
     */
    public static function paymentBreakout(array $items): array
    {
        $dues = 0;
        $donation = 0;
        $repeater = 0;
        $carrier = 0;
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $cents = (int) ($item['amount_cents'] ?? 0);
            $action = (int) ($item['id_payaction'] ?? 0);
            if ($action === 7) {
                $donation += $cents;
            } elseif ($action === 5) {
                $repeater += $cents;
            } elseif ($action === 10) {
                $carrier += $cents;
            } else {
                $dues += $cents;
            }
        }

        return [
            'dues_cents' => $dues,
            'donation_cents' => $donation,
            'repeater_cents' => $repeater,
            'carrier_cents' => $carrier,
            'total_cents' => $dues + $donation + $repeater + $carrier,
        ];
    }

    public static function money(int $cents): string
    {
        return '$' . number_format($cents / 100, 2);
    }

    /**
     * @param array{dues_cents: int, donation_cents: int, repeater_cents?: int, carrier_cents: int, total_cents: int} $breakout
     */
    public static function welcomeHtml(string $name, array $breakout): string
    {
        $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $dues = self::money((int) $breakout['dues_cents']);
        $donation = self::money((int) $breakout['donation_cents']);
        $repeater = self::money((int) ($breakout['repeater_cents'] ?? 0));
        $carrier = self::money((int) $breakout['carrier_cents']);
        $total = self::money((int) $breakout['total_cents']);

        return <<<HTML
            <div style="font-family: Arial, sans-serif; color: #222; line-height: 1.6; max-width: 640px; margin: 0 auto;">
              <h2 style="color: #174f78;">Welcome to MDARC</h2>
              <p>Hello {$safeName},</p>
              <p>Thank you for your payment and for joining the Mount Diablo Amateur Radio Club. We are glad to welcome you as a new MDARC member.</p>
              <p>Your payment:</p>
              <ul>
                <li>Dues: {$dues}</li>
                <li>The Carrier: {$carrier}</li>
                <li>MDARC Donation: {$donation}</li>
                <li>Repeater Donation: {$repeater}</li>
                <li><strong>Total: {$total}</strong></li>
              </ul>
              <p>73,<br>MDARC Membership Chair</p>
            </div>
            HTML;
    }

    /**
     * @param list<string> $errors
     */
    private static function donationAmount(string $raw, string $label, array &$errors): float
    {
        $amount = self::parseMoney($raw);
        if ($amount === null || $amount > 10000) {
            $errors[] = $label . ' must be a dollar amount, or $0.00.';

            return 0.0;
        }
        if ($amount > 0 && $amount < 5) {
            $errors[] = $label . ' must be at least $5.00.';

            return 0.0;
        }

        return $amount;
    }

    public static function parseMoney(string $raw): ?float
    {
        $clean = str_replace(['$', ',', ' '], '', trim($raw));
        if ($clean === '') {
            return 0.0;
        }
        if (! preg_match('/\A\d+(\.\d{1,2})?\z/', $clean)) {
            return null;
        }

        return round((float) $clean, 2);
    }

    /**
     * @param array<string, mixed> $post
     */
    private static function comment(array $post): string
    {
        $heard = [
            'arrlWeb' => 'Heard about MDARC on the ARRL website.',
            'mdarcTest' => 'Heard about MDARC during MDARC license testing.',
            'otherTest' => 'Heard about MDARC during another club\'s license testing.',
            'otherReason' => 'Heard about MDARC another way.',
        ];
        $key = (string) ($post['howHeard'] ?? '');
        $parts = [];
        if (isset($heard[$key]) && $key !== 'otherReason') {
            $parts[] = $heard[$key];
        }
        $other = self::text($post['txtOtherReason'] ?? '');
        if ($other !== '') {
            $parts[] = $other;
        }
        if (($post['add_fam'] ?? '') === 'add_fam') {
            $parts[] = 'Requested a family member at the same address.';
        }

        return implode(' ', $parts);
    }

    /**
     * @param list<string> $errors
     */
    private static function requireLength(array &$errors, string $label, string $value, int $min, int $max): void
    {
        $length = strlen($value);
        if ($length < $min || $length > $max) {
            $errors[] = $label . ' must be ' . $min . ' to ' . $max . ' characters.';
        }
    }

    private static function text(mixed $value): string
    {
        return trim(preg_replace('/\s+/', ' ', (string) $value) ?? '');
    }

    /**
     * @return string|false Empty string when blank, formatted number, or false when invalid.
     */
    private static function phone(mixed $value, int $max): string|false
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return '';
        }
        $digits = preg_replace('/\D/', '', $raw) ?? '';
        if (strlen($digits) === 11 && str_starts_with($digits, '1')) {
            $digits = substr($digits, 1);
        }
        if (strlen($digits) !== 10) {
            return false;
        }
        $formatted = substr($digits, 0, 3) . '-' . substr($digits, 3, 3) . '-' . substr($digits, 6);

        return strlen($formatted) <= $max ? $formatted : false;
    }
}
