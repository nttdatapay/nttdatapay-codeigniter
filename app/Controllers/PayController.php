<?php

namespace App\Controllers;

use App\Libraries\AtomPay\AtomGcmCryptoService;
use App\Libraries\AtomPay\AtomOAuthService;
use App\Libraries\AtomPay\AtomPayService;
use App\Libraries\AtomPay\AtomResponseService;
use Config\AtomPay;
use Throwable;

class PayController extends BaseController
{
    public function index(): string
    {
        $config = config(AtomPay::class);

        $payData = [
            'merchId' => $config->merchId,
            'clientSecret' => $config->clientSecret,
            'product' => $config->product,
            'amount' => $config->defaultAmount,
            'txnId' => uniqid(),
            'date' => date('Y-m-d H:i:s'),
            'oauthUrl' => $config->oauthUrl,
            'orderUrl' => $config->orderUrl,
            'reqEncKey' => $config->reqEncKey,
            'respEncKey' => $config->respEncKey,
            'custEmail' => $config->custEmail,
            'custMobile' => $config->custMobile,
            'custAccNo' => $config->custAccNo,
            'txnCurrency' => $config->txnCurrency,
            'returnUrl' => $config->returnUrl,
            'udf1' => $config->udf1,
            'udf2' => $config->udf2,
            'udf3' => $config->udf3,
            'udf4' => $config->udf4,
            'udf5' => $config->udf5,
            'cacertPath' => WRITEPATH . $config->cacertPath,
        ];

        $atomPayService = new AtomPayService(new AtomGcmCryptoService(), new AtomOAuthService());

        try {
            $atomTokenId = $atomPayService->requestTokenId($payData);
        } catch (Throwable $e) {
            log_message('error', 'AtomPay request failed: ' . $e->getMessage());

            return $this->response->setStatusCode(500)
                ->setBody('Unable to initiate the payment request. Please try again later.')
                ->getBody();
        }

        return view('atompay', [
            'data' => $payData,
            'atomTokenId' => $atomTokenId,
            'requestJson' => json_encode(
                $atomPayService->getLastRequestPayload(),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
            ),
        ]);
    }

    public function response(): string
    {
        $config = config(AtomPay::class);
        $encData = $this->request->getPost('encData') ?? '';

        $atomResponseService = new AtomResponseService(new AtomGcmCryptoService());

        try {
            $result = $atomResponseService->process($encData, $config->respEncKey);
        } catch (Throwable $e) {
            log_message('error', 'AtomPay response processing failed: ' . $e->getMessage());

            return $this->response->setStatusCode(500)
                ->setBody('Unable to process the payment response. Please try again later.')
                ->getBody();
        }

        return view('atompay_response', [
            'result' => $result,
            'responseJson' => json_encode($result['raw'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        ]);
    }
}
