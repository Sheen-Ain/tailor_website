<?php

namespace App\Support;

use Throwable;

class License
{
    // Same code every time on the same PC, different on every other PC
    public static function machineCode(): string
    {
        $cache = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'gs-machine.cache';
        $pattern = '/^GS-[0-9A-F]{4}(-[0-9A-F]{4}){3}$/';

        if (is_file($cache) && filemtime($cache) > time() - 600) {
            $cached = trim((string) file_get_contents($cache));

            if (preg_match($pattern, $cached)) {
                return $cached;
            }
        }

        $output = (string) @shell_exec('reg query HKLM\SOFTWARE\Microsoft\Cryptography /v MachineGuid 2>NUL');

        if (! preg_match('/MachineGuid\s+REG_SZ\s+([0-9A-Za-z-]+)/', $output, $match)) {
            return 'UNKNOWN';
        }

        $hash = strtoupper(substr(hash('sha256', config('license.salt') . strtolower($match[1])), 0, 16));
        $code = 'GS-' . implode('-', str_split($hash, 4));

        @file_put_contents($cache, $code);

        return $code;
    }

    public static function check(): bool
    {
        $path = (string) config('license.path');

        if (! is_file($path)) {
            return false;
        }

        return self::verify((string) file_get_contents($path));
    }

    public static function verify(string $raw): bool
    {
        try {
            $parts = explode('.', preg_replace('/\s+/', '', $raw));

            if (count($parts) !== 2) {
                return false;
            }

            $payload = base64_decode($parts[0], true);
            $signature = base64_decode($parts[1], true);
            $key = base64_decode((string) config('license.public_key'), true);

            if ($payload === false || $signature === false || $key === false) {
                return false;
            }

            if (strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES || strlen($key) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
                return false;
            }

            if (! sodium_crypto_sign_verify_detached($signature, $payload, $key)) {
                return false;
            }

            $data = json_decode($payload, true);

            if (! is_array($data) || ($data['machine'] ?? null) !== self::machineCode()) {
                return false;
            }

            if (! empty($data['expires']) && date('Y-m-d') > $data['expires']) {
                return false;
            }

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public static function save(string $raw): void
    {
        $path = (string) config('license.path');

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }

        file_put_contents($path, preg_replace('/\s+/', '', $raw));
    }
}