<?php namespace App\Libraries;

use Config\Services;
use Throwable;

class PasswordPolicy
{
    public const MIN_LENGTH = 12;
    public const MAX_LENGTH = 128;

    /**
     * Validate length, confirmation, and breach status. Updated
     *
     * The breach lookup fails closed: a password cannot be accepted unless the
     * HIBP check completes successfully.
     */
    public function validate(string $password, string $confirmation): array
    {
        $length = function_exists('mb_strlen') ? mb_strlen($password, 'UTF-8') : strlen($password);
        $lengthValid = $length >= self::MIN_LENGTH && $length <= self::MAX_LENGTH;
        $matches = hash_equals($password, $confirmation);
        $breached = null;

        if ($lengthValid) {
            $breached = $this->isBreached($password);
        }

        return [
            'flag' => $lengthValid && $matches && $breached === false,
            'pass_comp' => $lengthValid,
            'pass_length' => $lengthValid,
            'pass_match' => $matches,
            'pass_breached' => $breached === true,
            'pass_check_available' => $breached !== null,
        ];
    }

    public function hash(string $password): string
    {
        return password_hash($password, PASSWORD_ARGON2ID);
    }

    /**
     * Return true when breached, false when clear, or null when unavailable.
     */
    protected function isBreached(string $password): ?bool
    {
        $hash = strtoupper(sha1($password));
        $prefix = substr($hash, 0, 5);
        $suffix = substr($hash, 5);

        try {
            $client = Services::curlrequest([
                'timeout' => 4,
                'http_errors' => false,
            ], null, null, false);
            $response = $client->get('https://api.pwnedpasswords.com/range/' . $prefix, [
                'headers' => [
                    'Add-Padding' => 'true',
                    'User-Agent' => 'MDARC-Next Password Policy',
                ],
            ]);

            if ($response->getStatusCode() !== 200) {
                return null;
            }

            foreach (preg_split('/\r\n|\r|\n/', (string) $response->getBody()) as $line) {
                [$candidate, $count] = array_pad(explode(':', trim($line), 2), 2, null);
                if ($count !== null && (int) $count > 0 && hash_equals($suffix, strtoupper($candidate))) {
                    return true;
                }
            }

            return false;
        } catch (Throwable $exception) {
            log_message('warning', 'HIBP password check failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }
}
