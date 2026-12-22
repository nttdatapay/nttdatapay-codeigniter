<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class AtomPay extends BaseConfig
{
    public string $merchId;
    public string $product;
    public string $clientSecret;
    public string $oauthUrl;
    public string $orderUrl;
    public string $reqEncKey;
    public string $respEncKey;
    public string $custEmail;
    public string $custMobile;
    public string $custAccNo;
    public string $returnUrl;
    public string $txnCurrency;
    public string $defaultAmount;
    public string $udf1;
    public string $udf2;
    public string $udf3;
    public string $udf4;
    public string $udf5;
    public string $cacertPath;

    public function __construct()
    {
        parent::__construct();

        $this->merchId      = (string) env('ATOMPAY_MERCH_ID', '');
        $this->product      = (string) env('ATOMPAY_PRODUCT', '');
        $this->clientSecret = (string) env('ATOMPAY_CLIENT_SECRET', '');
        $this->oauthUrl     = (string) env('ATOMPAY_OAUTH_URL', '');
        $this->orderUrl     = (string) env('ATOMPAY_ORDER_URL', '');
        $this->reqEncKey    = (string) env('ATOMPAY_REQUEST_ENCRYPTION_KEY', '');
        $this->respEncKey   = (string) env('ATOMPAY_RESPONSE_ENCRYPTION_KEY', '');
        $this->custEmail    = (string) env('ATOMPAY_CUST_EMAIL', '');
        $this->custMobile   = (string) env('ATOMPAY_CUST_MOBILE', '');
        $this->custAccNo    = (string) env('ATOMPAY_CUST_ACC_NO', '');
        $this->returnUrl    = (string) env('ATOMPAY_RETURN_URL', '');
        $this->txnCurrency  = (string) env('ATOMPAY_TXN_CURRENCY', 'INR');
        $this->defaultAmount = (string) env('ATOMPAY_DEFAULT_AMOUNT', '0.00');
        $this->udf1         = (string) env('ATOMPAY_UDF1', '');
        $this->udf2         = (string) env('ATOMPAY_UDF2', '');
        $this->udf3         = (string) env('ATOMPAY_UDF3', '');
        $this->udf4         = (string) env('ATOMPAY_UDF4', '');
        $this->udf5         = (string) env('ATOMPAY_UDF5', '');
        $this->cacertPath   = (string) env('ATOMPAY_CACERT_PATH', 'atompay/cacert.pem');
    }
}
