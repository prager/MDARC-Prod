<?php

namespace App\Libraries;

/** Opaque browser tokens select the database independently of CI_ENVIRONMENT. update */
final class BrowserMode
{
    public const COOKIE = 'mdarc_mode';

    public static function current(): string
    {
        return self::resolve(WRITEPATH . 'browser-modes', $_COOKIE[self::COOKIE] ?? null);
    }

    public static function resolve(string $directory, mixed $token): string
    {
        if (! is_string($token) || ! preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return 'production';
        }
        $record = @file_get_contents($directory . '/' . $token);
        return $record === 'development' ? 'development' : 'production';
    }

    public static function issue(string $directory, string $mode): string
    {
        if (! in_array($mode, ['production', 'development'], true)) {
            throw new \InvalidArgumentException('Invalid mode');
        }
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new \RuntimeException('Cannot create mode storage');
        }
        $token = bin2hex(random_bytes(32));
        if (file_put_contents($directory . '/' . $token, $mode, LOCK_EX) === false) {
            throw new \RuntimeException('Cannot save mode');
        }
        chmod($directory . '/' . $token, 0600);
        return $token;
    }
}
