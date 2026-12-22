<?php

namespace App\Libraries\AtomPay;

use RuntimeException;

/**
 * OTSv2/ORDER_API request flow, ported from corePHP-v2's
 * PaymentProcessor::initiatePayment().
 */
class AtomPayService
{
    /** @var array<string, mixed>|null */
    private ?array $lastRequestPayload = null;

    public function __construct(
        private readonly AtomGcmCryptoService $crypto,
        private readonly AtomOAuthService $oauth,
    ) {
    }

    public function getLastRequestPayload(): ?array
    {
        return $this->lastRequestPayload;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function requestTokenId(array $data): ?string
    {
        $oauthResult = $this->oauth->getAccessToken($data['oauthUrl'], $data['merchId'], $data['clientSecret']);

        if (! $oauthResult['success']) {
            throw new RuntimeException('Failed to obtain access token: ' . $oauthResult['error']);
        }

        $payload = $this->buildPayload($data);
        $this->lastRequestPayload = $payload;

        $jsonData = json_encode($payload, JSON_UNESCAPED_SLASHES);
        $encData = $this->crypto->encrypt($jsonData, $data['reqEncKey']);

        $response = $this->postToGateway($data['orderUrl'], $data['cacertPath'], $encData, $data['merchId'], $oauthResult['access_token']);

        return $this->parseResponse($response, $data['respEncKey']);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function buildPayload(array $data): array
    {
        return [
            'payInstrument' => [
                'headDetails' => [
                    'version' => 'OTSv1.1',
                    'api' => 'ORDER_API',
                    'platform' => 'FLASH',
                ],
                'merchDetails' => [
                    'merchId' => $data['merchId'],
                    'merchTxnId' => $data['txnId'],
                    'merchTxnDate' => $data['date'],
                ],
                'payDetails' => [
                    'amount' => $data['amount'],
                    'product' => $data['product'],
                    'custAccNo' => $data['custAccNo'],
                    'txnCurrency' => $data['txnCurrency'],
                    'prodDetails' => [
                        [
                            'prodName' => $data['product'],
                            'prodAmount' => $data['amount'],
                        ],
                    ],
                ],
                'custDetails' => [
                    'custEmail' => $data['custEmail'],
                    'custMobile' => $data['custMobile'],
                ],
                'extras' => [
                    'udf1' => $data['udf1'],
                    'udf2' => $data['udf2'],
                    'udf3' => $data['udf3'],
                    'udf4' => $data['udf4'],
                    'udf5' => $data['udf5'],
                ],
            ],
        ];
    }

    private function postToGateway(string $orderUrl, string $cacertPath, string $encData, string $merchId, string $accessToken): string
    {
        $postData = 'encData=' . urlencode($encData) . '&merchId=' . $merchId;

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $orderUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_CAINFO => $cacertPath,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $postData,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/x-www-form-urlencoded',
                'Content-Length: ' . strlen($postData),
            ],
        ]);

        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);

        if ($curlError) {
            throw new RuntimeException('AtomPay order request failed: ' . $curlError);
        }

        if ($httpCode !== 200) {
            throw new RuntimeException('AtomPay order request returned HTTP ' . $httpCode);
        }

        return $response;
    }

    private function parseResponse(string $response, string $respEncKey): ?string
    {
        if (str_contains($response, 'merchId=') && str_contains($response, 'encData=')) {
            parse_str($response, $parsed);

            if (! isset($parsed['encData'])) {
                throw new RuntimeException('encData not found in AtomPay response.');
            }

            $decrypted = $this->crypto->decrypt((string) $parsed['encData'], $respEncKey);
            $responseData = json_decode($decrypted, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new RuntimeException('Failed to parse decrypted AtomPay response.');
            }
        } else {
            $responseData = json_decode($response, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new RuntimeException('Failed to parse AtomPay response: ' . json_last_error_msg());
            }
        }

        if (! empty($responseData['orderId'])) {
            return (string) $responseData['orderId'];
        }

        if (($responseData['responseDetails']['txnStatusCode'] ?? null) === 'OTS0000') {
            return (string) ($responseData['atomTokenId'] ?? $responseData['orderId'] ?? '');
        }

        $message = $responseData['responseDetails']['message'] ?? 'Transaction failed';
        $errorCode = $responseData['responseDetails']['txnStatusCode'] ?? 'UNKNOWN';

        throw new RuntimeException("AtomPay order request was rejected: {$message} (code: {$errorCode})");
    }
}
