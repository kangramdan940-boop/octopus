<?php declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Str;

class TwoFactorService
{
    public function generateSecret(int $bytes = 20): string
    {
        $raw = random_bytes($bytes);

        return $this->base32Encode($raw);
    }

    public function otpAuthUri(string $appName, string $accountLabel, string $secret): string
    {
        $issuer = rawurlencode($appName);
        $label = rawurlencode($appName.':'.$accountLabel);

        return "otpauth://totp/{$label}?secret={$secret}&issuer={$issuer}&digits=6&period=30";
    }

    public function verifyTotp(string $secret, string $code, int $window = 1): bool
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';
        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $secretBin = $this->base32Decode($secret);
        $timeStep = 30;
        $counter = intdiv(time(), $timeStep);

        for ($i = -$window; $i <= $window; $i++) {
            $expected = $this->hotp($secretBin, $counter + $i);
            if (hash_equals($expected, $code)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];

        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(Str::random(10));
        }

        return $codes;
    }

    private function hotp(string $secretBin, int $counter): string
    {
        $counterBin = pack('N*', 0) . pack('N*', $counter);

        $hash = hash_hmac('sha1', $counterBin, $secretBin, true);
        $offset = ord(substr($hash, -1)) & 0x0F;

        $part = substr($hash, $offset, 4);
        $value = unpack('N', $part)[1] & 0x7FFFFFFF;

        $mod = $value % 1000000;

        return str_pad((string) $mod, 6, '0', STR_PAD_LEFT);
    }

    private function base32Encode(string $data): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        $out = '';

        $len = strlen($data);
        for ($i = 0; $i < $len; $i++) {
            $bits .= str_pad(decbin(ord($data[$i])), 8, '0', STR_PAD_LEFT);
        }

        $chunks = str_split($bits, 5);
        foreach ($chunks as $chunk) {
            if (strlen($chunk) < 5) {
                $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            }
            $out .= $alphabet[bindec($chunk)];
        }

        return $out;
    }

    private function base32Decode(string $encoded): string
    {
        $encoded = strtoupper($encoded);
        $encoded = preg_replace('/[^A-Z2-7]/', '', $encoded) ?? '';

        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $map = [];
        for ($i = 0; $i < strlen($alphabet); $i++) {
            $map[$alphabet[$i]] = $i;
        }

        $bits = '';
        $len = strlen($encoded);
        for ($i = 0; $i < $len; $i++) {
            $c = $encoded[$i];
            if (! array_key_exists($c, $map)) {
                continue;
            }
            $bits .= str_pad(decbin((int) $map[$c]), 5, '0', STR_PAD_LEFT);
        }

        $bytes = str_split($bits, 8);
        $out = '';
        foreach ($bytes as $byte) {
            if (strlen($byte) !== 8) {
                continue;
            }
            $out .= chr(bindec($byte));
        }

        return $out;
    }
}