<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Decodes WHMCS encrypted strings (tblhosting.password, tblservers.password/accesshash)
 * via official WHMCS DecryptPassword API or offline cc_encryption_hash routines.
 */
final class WhmcsCrypto
{
    /** @var array<string, string> */
    private static array $memCache = [];
    private static ?string $apiMode = null;

    /**
     * Decrypts a WHMCS cipher value using Live API first (if configured), then offline hash fallbacks.
     */
    public static function decrypt(string $cipher, array $cfg): string
    {
        $cipher = trim($cipher);
        if ($cipher === '') {
            return '';
        }
        if (isset(self::$memCache[$cipher])) {
            return self::$memCache[$cipher];
        }

        // 1. Live WHMCS DecryptPassword API (official & guarantees 100% WHMCS 8.x parity)
        $apiUrl  = rtrim(trim((string) ($cfg['api_url'] ?? '')), '/');
        $apiId   = trim((string) ($cfg['api_identifier'] ?? ''));
        $apiSec  = trim((string) ($cfg['api_secret'] ?? ''));
        if ($apiUrl !== '' && $apiId !== '' && $apiSec !== '') {
            $res = self::decryptViaApi($apiUrl, $apiId, $apiSec, $cipher);
            if ($res !== null) {
                return self::$memCache[$cipher] = $res;
            }
        }

        // 2. Offline WHMCS cc_encryption_hash decryption
        $ccHash = (string) ($cfg['cc_hash'] ?? '');
        if ($ccHash !== '') {
            $offline = self::decryptOffline($cipher, $ccHash);
            if ($offline !== null) {
                return self::$memCache[$cipher] = $offline;
            }
        }

        return '';
    }

    public static function decryptViaApi(string $baseUrl, string $identifier, string $secret, string $cipher): ?string
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $endpoint = str_ends_with(strtolower($baseUrl), 'api.php')
            ? $baseUrl
            : ($baseUrl . '/includes/api.php');

        static $ch = null;
        static $lastEndpoint = '';
        if ($ch === null || $lastEndpoint !== $endpoint) {
            $ch = curl_init($endpoint);
            if ($ch === false) {
                return null;
            }
            $lastEndpoint = $endpoint;
        }

        $sendCall = static function (array $fields) use ($ch): array {
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => http_build_query($fields),
                CURLOPT_TIMEOUT        => 4,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_HTTPHEADER     => ['Accept: application/json'],
            ]);
            $raw  = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $json = ($code === 200 && is_string($raw)) ? json_decode($raw, true) : null;
            return is_array($json) ? $json : [];
        };

        $apiPayload = ['action' => 'DecryptPassword', 'identifier' => $identifier, 'secret' => $secret, 'password2' => $cipher, 'responsetype' => 'json'];
        $adminPayload = ['action' => 'DecryptPassword', 'username' => $identifier, 'password' => md5($secret), 'password2' => $cipher, 'responsetype' => 'json'];

        if (self::$apiMode === 'admin') {
            $j2 = $sendCall($adminPayload);
            return ($j2['result'] ?? '') === 'success' && isset($j2['password']) ? (string) $j2['password'] : null;
        }

        $json = $sendCall($apiPayload);
        if (($json['result'] ?? '') === 'success' && isset($json['password'])) {
            self::$apiMode = 'api';
            return (string) $json['password'];
        }
        if (self::$apiMode === null && stripos((string) ($json['message'] ?? ''), 'Authentication') !== false) {
            $j2 = $sendCall($adminPayload);
            if (($j2['result'] ?? '') === 'success' && isset($j2['password'])) {
                self::$apiMode = 'admin';
                return (string) $j2['password'];
            }
        }
        return null;
    }

    public static function decryptOffline(string $cipher, string $ccHash): ?string
    {
        $raw = base64_decode($cipher, true);
        if ($raw === false || $raw === '') {
            return null;
        }

        // Format A: Classic WHMCS MD5/SHA1 stream XOR with seed
        $keyseed = md5(md5($ccHash)) . md5($ccHash);
        $key = sha1(md5(substr($keyseed, 0, 32)));
        $hexRaw = @hex2bin(bin2hex($raw));
        if ($hexRaw !== false && strlen($hexRaw) > 16) {
            // Try WHMCS AES-256-CTR / CBC when 16-byte IV prefix is present
            $iv = substr($raw, 0, 16);
            $ct = substr($raw, 16);
            $derivedKey32 = substr($keyseed, 0, 32);
            foreach (['aes-256-ctr', 'aes-256-cfb', 'aes-256-cbc', 'aes-128-cbc'] as $algo) {
                $useKey = $algo === 'aes-128-cbc' ? substr($derivedKey32, 0, 16) : $derivedKey32;
                $dec = @openssl_decrypt($ct, $algo, $useKey, OPENSSL_RAW_DATA, $iv);
                if (is_string($dec) && $dec !== '' && self::looksPrintable($dec)) {
                    return $dec;
                }
                // Try binary SHA256(ccHash) key as well
                $binKey = hash('sha256', $ccHash, true);
                $dec2 = @openssl_decrypt($ct, $algo, $binKey, OPENSSL_RAW_DATA, $iv);
                if (is_string($dec2) && $dec2 !== '' && self::looksPrintable($dec2)) {
                    return $dec2;
                }
            }
        }

        // Format B: Classic WHMCS <= 6 custom key-hash loop (20-char checksum or raw XOR)
        if ($key !== '') {
            $out = '';
            $kLen = strlen($key);
            for ($i = 0, $n = strlen($raw); $i < $n; $i++) {
                $out .= chr(ord($raw[$i]) ^ ord($key[$i % $kLen]));
            }
            if (self::looksPrintable($out)) {
                return $out;
            }
        }

        return null;
    }

    private static function looksPrintable(string $s): bool
    {
        if ($s === '' || strlen($s) > 2048) {
            return false;
        }
        return preg_match('/^[\x20-\x7E\r\n\t]+$/', $s) === 1;
    }
}
