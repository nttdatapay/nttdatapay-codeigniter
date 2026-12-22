<?php

use App\Libraries\AtomPay\AtomGcmCryptoService;
use App\Libraries\AtomPay\AtomResponseService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class AtomResponseServiceTest extends CIUnitTestCase
{
    private AtomGcmCryptoService $crypto;
    private AtomResponseService $responseService;
    private string $key;

    protected function setUp(): void
    {
        parent::setUp();

        $this->crypto = new AtomGcmCryptoService();
        $this->responseService = new AtomResponseService($this->crypto);
        $this->key = base64_encode(random_bytes(32));
    }

    private function encryptPayload(array $payInstrument): string
    {
        return $this->crypto->encrypt(json_encode(['payInstrument' => $payInstrument]), $this->key);
    }

    public function testSuccessfulResponseIsNormalized(): void
    {
        $encData = $this->encryptPayload([
            'responseDetails' => ['txnStatusCode' => 'OTS0000'],
            'merchDetails' => ['merchTxnId' => 'TXN123', 'merchTxnDate' => '2026-12-11'],
            'payModeSpecificData' => ['bankDetails' => ['bankTxnId' => 'BANK456']],
            'payDetails' => ['amount' => '100.00'],
        ]);

        $result = $this->responseService->process($encData, $this->key);

        $this->assertTrue($result['success']);
        $this->assertSame('OTS0000', $result['statusCode']);
        $this->assertSame('TXN123', $result['merchTxnId']);
        $this->assertSame('2026-12-11', $result['merchTxnDate']);
        $this->assertSame('BANK456', $result['bankTxnId']);
        $this->assertSame('100.00', $result['amount']);
    }

    public function testFailedResponseIsNormalized(): void
    {
        $encData = $this->encryptPayload([
            'responseDetails' => ['txnStatusCode' => 'OTS0001'],
            'merchDetails' => ['merchTxnId' => 'TXN999', 'merchTxnDate' => '2026-12-11'],
        ]);

        $result = $this->responseService->process($encData, $this->key);

        $this->assertFalse($result['success']);
        $this->assertSame('OTS0001', $result['statusCode']);
        $this->assertSame('TXN999', $result['merchTxnId']);
        $this->assertNull($result['bankTxnId']);
        $this->assertNull($result['amount']);
    }

    public function testMissingFieldsFallBackToNull(): void
    {
        $encData = $this->encryptPayload([]);

        $result = $this->responseService->process($encData, $this->key);

        $this->assertFalse($result['success']);
        $this->assertNull($result['statusCode']);
        $this->assertNull($result['merchTxnId']);
        $this->assertNull($result['merchTxnDate']);
        $this->assertNull($result['bankTxnId']);
        $this->assertNull($result['amount']);
    }

    public function testRawPayloadIsPreservedForJsonDisplay(): void
    {
        $payInstrument = [
            'responseDetails' => ['txnStatusCode' => 'OTS0000'],
            'merchDetails' => ['merchTxnId' => 'TXN123', 'merchTxnDate' => '2026-12-11'],
        ];
        $encData = $this->encryptPayload($payInstrument);

        $result = $this->responseService->process($encData, $this->key);

        $this->assertSame($payInstrument, $result['raw']['payInstrument']);
    }

    public function testDecryptionWithWrongKeyThrows(): void
    {
        $encData = $this->encryptPayload(['responseDetails' => ['txnStatusCode' => 'OTS0000']]);
        $wrongKey = base64_encode(random_bytes(32));

        $this->expectException(RuntimeException::class);

        $this->responseService->process($encData, $wrongKey);
    }
}
