<?php

namespace App\Libraries\AtomPay;

use RuntimeException;

/**
 * AES-256-GCM crypto for the OTSv2/ORDER_API flow, ported from
 * corePHP-v2's AtomAES library.
 */
class AtomGcmCryptoService
{
    private const METHOD = 'aes-256-gcm';
    private const TAG_LENGTH = 16;
    private const IV_LENGTH = 12;

    public function encrypt(string $plainText, string $base64Key): string
    {
        $key = base64_decode($base64Key);

        if (strlen($key) !== 32) {
            throw new RuntimeException('Invalid key length: expected 32 bytes, got ' . strlen($key) . ' bytes');
        }

        $iv = openssl_random_pseudo_bytes(self::IV_LENGTH);
        $tag = '';
        $cipherText = openssl_encrypt($plainText, self::METHOD, $key, OPENSSL_RAW_DATA, $iv, $tag);

        if ($cipherText === false || strlen($tag) !== self::TAG_LENGTH) {
            throw new RuntimeException('AtomPay GCM encryption failed.');
        }

        return base64_encode($iv . $cipherText . $tag);
    }

    public function decrypt(string $encData, string $base64Key): string
    {
        $key = base64_decode($base64Key);

        if (strlen($key) !== 32) {
            throw new RuntimeException('Invalid key length: expected 32 bytes, got ' . strlen($key) . ' bytes');
        }

        $in = base64_decode(str_replace(' ', '+', trim($encData)));

        if (strlen($in) < self::IV_LENGTH + self::TAG_LENGTH) {
            throw new RuntimeException('Invalid encrypted data length.');
        }

        $iv = substr($in, 0, self::IV_LENGTH);
        $tag = substr($in, -self::TAG_LENGTH);
        $cipherText = substr($in, self::IV_LENGTH, strlen($in) - self::IV_LENGTH - self::TAG_LENGTH);

        if ($cipherText === '') {
            throw new RuntimeException('No ciphertext found in encrypted data.');
        }

        $plainText = openssl_decrypt($cipherText, self::METHOD, $key, OPENSSL_RAW_DATA, $iv, $tag);

        if ($plainText === false) {
            throw new RuntimeException('AtomPay GCM decryption failed.');
        }

        return $plainText;
    }
}
