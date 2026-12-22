<?php

namespace App\Libraries\AtomPay;

/**
 * OTSv2/ORDER_API response flow, ported from corePHP-v2's
 * ResponseHandler::getTransactionDetails(). No HMAC signature check here:
 * corePHP-v2's response.php has no equivalent, and OTSv2's bearer-token/TLS
 * model doesn't carry the old mmp_txn/mer_txn/f_code-style flat fields the
 * Phase A HMAC was computed over.
 */
class AtomResponseService
{
    public function __construct(private readonly AtomGcmCryptoService $crypto)
    {
    }

    /**
     * @return array{success: bool, statusCode: ?string, merchTxnId: ?string, merchTxnDate: ?string, bankTxnId: ?string, amount: ?string, raw: array}
     */
    public function process(string $encData, string $respEncKey): array
    {
        $decData = $this->crypto->decrypt($encData, $respEncKey);
        $jsonData = json_decode($decData, true) ?? [];

        $instrument = $jsonData['payInstrument'] ?? [];
        $statusCode = $instrument['responseDetails']['statusCode']
            ?? $instrument['responseDetails']['txnStatusCode']
            ?? null;

        return [
            'success' => $statusCode === 'OTS0000',
            'statusCode' => $statusCode,
            'merchTxnId' => $instrument['merchDetails']['merchTxnId'] ?? null,
            'merchTxnDate' => $instrument['merchDetails']['merchTxnDate'] ?? null,
            'bankTxnId' => $instrument['payModeSpecificData']['bankDetails']['bankTxnId'] ?? null,
            'amount' => $instrument['payDetails']['amount'] ?? null,
            'raw' => $jsonData,
        ];
    }
}
