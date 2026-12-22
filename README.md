# CodeIgniter v2 — NTT DATA Pay (OTSv2/ORDER_API) Integration

A CodeIgniter 4 reference integration for the NTT DATA payment
gateway, upgraded to the current **OTSv2 / ORDER_API** flow (OAuth2 + AES-256-GCM).



## How it works

1. **`GET /pay`** (`PayController::index`) builds the order payload, requests an
   OAuth2 access token, encrypts the payload with AES-256-GCM, and posts it to
   NTTDATA's Order API. The resulting `atomTokenId`/`orderId` is rendered into a
   checkout page that loads hosted JS (`atomcheckout.js`) and launches
   the hosted payment page.
2. The customer completes payment on NTTDATA's hosted page.
3. NTTDATA POSTs the encrypted result back to **`POST /response`**
   (`PayController::response`), which decrypts it and renders a transaction
   summary (status, merchant/bank transaction IDs, amount).

## Class layout (`app/Libraries/AtomPay/`)

| Class | Responsibility |
|---|---|
| `AtomGcmCryptoService` | AES-256-GCM encrypt/decrypt. Base64-decoded 32-byte key, random 12-byte IV, 16-byte auth tag; payload is `base64(iv . ciphertext . tag)`. |
| `AtomOAuthService` | OAuth2 client-credentials token fetch (`Authorization: Basic base64(merchId:clientSecret)`). Normalizes success/error shapes; never throws on a failed HTTP call. |
| `AtomPayService` | Builds the `payInstrument` order payload, obtains an access token, encrypts and posts it to the Order API, and determines success from the response (see below). Exposes `getLastRequestPayload()` for the "Show JSON Request" debug panel. |
| `AtomResponseService` | Decrypts the callback payload and normalizes it into `success`, `statusCode`, `merchTxnId`, `merchTxnDate`, `bankTxnId`, `amount`, and `raw` (the full decrypted payload, for the "Show JSON Response" debug panel). |

`app/Config/AtomPay.php` reads all AtomPay settings from the environment (see
**Configuration** below). `app/Controllers/PayController.php` wires the libraries
together and is the only place exceptions from the gateway are caught — failures
are logged via `log_message('error', ...)` and a generic message is shown to the
user; raw gateway errors, keys, and payloads are never surfaced to the browser.

### Order-request success determination

`AtomPayService` resolves success in three steps, in order:

1. `orderId` present in the response → success.
2. Else, legacy `responseDetails.txnStatusCode == 'OTS0000'` → success
   (`atomTokenId`/`orderId` used as a fallback token value).
3. Else → throws, using `responseDetails.message` / `txnStatusCode` from the
   response (falling back to a generic "Transaction failed" / "UNKNOWN").


## Configuration

All NTTDATA Pay settings are read from environment variables in `app/Config/AtomPay.php`.
Add the following to your `.env` (none of these are committed — see
`.env*` in `.gitignore`):

```env
ATOMPAY_MERCH_ID=
ATOMPAY_PRODUCT=
ATOMPAY_CLIENT_SECRET=
ATOMPAY_OAUTH_URL=
ATOMPAY_ORDER_URL=
ATOMPAY_REQUEST_ENCRYPTION_KEY=
ATOMPAY_RESPONSE_ENCRYPTION_KEY=
ATOMPAY_CUST_EMAIL=
ATOMPAY_CUST_MOBILE=
ATOMPAY_CUST_ACC_NO=
ATOMPAY_RETURN_URL=
ATOMPAY_TXN_CURRENCY=INR
ATOMPAY_DEFAULT_AMOUNT=50.00
ATOMPAY_UDF1=
ATOMPAY_UDF2=
ATOMPAY_UDF3=
ATOMPAY_UDF4=
ATOMPAY_UDF5=
ATOMPAY_CACERT_PATH=atompay/cacert.pem
```

- `ATOMPAY_REQUEST_ENCRYPTION_KEY` / `ATOMPAY_RESPONSE_ENCRYPTION_KEY` are
  base64-encoded 32-byte AES-256-GCM keys issued by AtomTech for your merchant.
- `ATOMPAY_CACERT_PATH` is resolved relative to CodeIgniter's `WRITEPATH`
  (i.e. `writable/atompay/cacert.pem` by default) and is used as the cURL
  `CAINFO` bundle when calling the gateway.
- Never commit real values for `ATOMPAY_CLIENT_SECRET` or either encryption key.
  No cardholder data (PAN/CVV/PIN) is ever read, stored, or logged by this app —
  card entry happens entirely on AtomTech's hosted checkout page.

## Routes

| Route | Method | Action |
|---|---|---|
| `/pay` | GET | `PayController::index` — builds the order and renders the checkout page |
| `/response` | POST | `PayController::response` — decrypts and renders AtomTech's callback |

`response` is excluded from CSRF verification (`app/Config/Filters.php`) since
AtomTech's server-to-server callback POST carries no CSRF token.

## Running locally

```bash
composer install
cp env .env   # then fill in the ATOMPAY_* values above
php spark serve --port 8080
```

Visit `http://localhost:8080/pay`.

## Tests

Unit tests live in `tests/unit/` and cover the crypto, OAuth, and response
services in isolation (no live gateway calls):

```bash
vendor/bin/phpunit --no-coverage
```

- `AtomGcmCryptoServiceTest` — encrypt/decrypt round trip, IV randomness,
  32-byte key-length enforcement, wrong-key/truncated-data rejection.
- `AtomOAuthServiceTest` — spins up a local `php -S` mock OAuth server
  (`tests/_support/Libraries/oauth-mock-server.php`) to cover success, header
  correctness, HTTP errors, bad JSON, and a missing `access_token`.
- `AtomResponseServiceTest` — success/failure/missing-field normalization and
  decryption-failure handling against real `AtomGcmCryptoService`-encrypted
  fixtures.

The only expected failures out of the box are the stock CI4 scaffold's
`ExampleDatabaseTest` cases, which require the `sqlite3` PHP extension and are
unrelated to AtomPay.
