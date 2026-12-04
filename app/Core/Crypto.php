<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * AES-256-GCM authenticated encryption for API secrets and server credentials.
 */
final class Crypto
{
    private const CIPHER = 'aes-256-gcm';

    public static function encrypt(string $plaintext, string $appKey): string
    {
        if ($plaintext === '') {
            return '';
        }
        $key = self::deriveKey($appKey);
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
        if ($ciphertext === false) {
            throw new RuntimeException('Encryption failed.');
        }
        return base64_encode($iv . $tag . $ciphertext);
    }

    public static function decrypt(string $encoded, string $appKey): string
    {
        if ($encoded === '') {
            return '';
        }
        $raw = base64_decode($encoded, true);
        if ($raw === false || strlen($raw) < 28) {
            throw new RuntimeException('Invalid encrypted payload.');
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $ciphertext = substr($raw, 28);
        $key = self::deriveKey($appKey);
        $plaintext = openssl_decrypt($ciphertext, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($plaintext === false) {
            throw new RuntimeException('Decryption failed or tampered payload.');
        }
        return $plaintext;
    }

    private static function deriveKey(string $appKey): string
    {
        return hash('sha256', $appKey, true);
    }
}
