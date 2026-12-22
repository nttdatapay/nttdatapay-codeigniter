<?php

use App\Libraries\AtomPay\AtomGcmCryptoService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class AtomGcmCryptoServiceTest extends CIUnitTestCase
{
    private AtomGcmCryptoService $crypto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->crypto = new AtomGcmCryptoService();
    }

    public function testEncryptDecryptRoundTripWithBase64ThirtyTwoByteKey(): void
    {
        $key = base64_encode(random_bytes(32));
        $plaintext = '{"payInstrument":{"headDetails":{"api":"ORDER_API"}}}';

        $encrypted = $this->crypto->encrypt($plaintext, $key);
        $decrypted = $this->crypto->decrypt($encrypted, $key);

        $this->assertSame($plaintext, $decrypted);
    }

    public function testEncryptProducesDifferentCiphertextEachCallDueToRandomIv(): void
    {
        $key = base64_encode(random_bytes(32));

        $first = $this->crypto->encrypt('same-plaintext', $key);
        $second = $this->crypto->encrypt('same-plaintext', $key);

        $this->assertNotSame($first, $second);
    }

    public function testEncryptRejectsKeyThatIsNotThirtyTwoBytesAfterBase64Decode(): void
    {
        $shortKey = base64_encode('too-short');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid key length');

        $this->crypto->encrypt('plaintext', $shortKey);
    }

    public function testDecryptRejectsKeyThatIsNotThirtyTwoBytesAfterBase64Decode(): void
    {
        $shortKey = base64_encode('too-short');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid key length');

        $this->crypto->decrypt('irrelevant', $shortKey);
    }

    public function testDecryptFailsWithWrongKey(): void
    {
        $key = base64_encode(random_bytes(32));
        $wrongKey = base64_encode(random_bytes(32));

        $encrypted = $this->crypto->encrypt('plaintext', $key);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('AtomPay GCM decryption failed.');

        $this->crypto->decrypt($encrypted, $wrongKey);
    }

    public function testDecryptRejectsTruncatedData(): void
    {
        $key = base64_encode(random_bytes(32));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid encrypted data length.');

        $this->crypto->decrypt(base64_encode('short'), $key);
    }
}
