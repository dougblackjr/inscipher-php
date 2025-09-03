# InsCipher API PHP Client

PSR-friendly client for **InsCipher** API (Transactions, Batch/Single import, Status, Search, **Tax Calculator**, **Diligent Forms**, and **Document Import**).

Docs referenced (checked on 2025-09-03):
- Base URL & Auth (API key & OAuth2): https://developer.inscipher.com/docs/authentication
- Transaction Search: https://developer.inscipher.com/docs/search-transactions
- Transaction Status & Batch Results: https://developer.inscipher.com/docs/transaction-batch-status
- Single Import: https://developer.inscipher.com/docs/single-transaction-import
- Batch Import: https://developer.inscipher.com/docs/transaction_import_api
- Document Import: https://developer.inscipher.com/docs/api-import-rest-api-to-import-documents-only
- Diligent Forms: https://developer.inscipher.com/docs/diligent-forms-api
- Tax Calculator: https://developer.inscipher.com/docs/tax-calculator-api

## Install
```bash
composer require triplenerdscore/inscipher-api-php
```

## Quick start
```php
use Tns\Inscipher\Inscipher;

// Options: apiKey header, or OAuth Bearer token
$client = Inscipher::make(
    baseUri: 'https://surpluslines.inscipher.com',
    apiKey: 'YOUR_API_KEY',                  // optional if using bearer
    bearerToken: null,                       // 'YOUR_ACCESS_TOKEN' for OAuth
    accept: 'application/json'
);

// 1) Tax Calculator
$calc = $client->taxCalculator->calculate([
    'physical_state' => 'CA',
    'line_of_business' => 'GEN-1001',
    'transaction_type' => 'PN',
    'premium' => 7000.32,
]);

// 2) Single Transaction Import
$r = $client->transactions->importSingle([/*... per docs ...*/]);

// 3) Batch Import
$batch = $client->transactions->importBatch([
  'transactions' => [/* array of transaction objects ... */]
]);

// 4) Batch Results
$status = $client->transactions->getBatchResults('912a65...');

// 5) Transaction Status (single)
$st1 = $client->transactions->getStatus(transactionId: 7009501);
$st2 = $client->transactions->getStatus(invoiceNumber: '480828');

// 6) Search Transactions by dates
$results = $client->transactions->search([
  'date_filed' => ['from' => '2024-01-01', 'to' => '2025-01-01']
]);

// 7) Document Import (by invoice number or by transaction id)
$docs = [
  ['code' => 'POLIC', 'name' => 'policy.pdf', 'file' => base64_encode(file_get_contents('policy.pdf'))]
];
$client->documents->importByInvoice('INVOICE-123', $docs, /*apiKeyOverride*/ null);
$client->documents->importByTransactionId(7009501, $docs, /*apiKeyOverride*/ null);

// 8) Diligent Forms
$link = $client->diligentForms->generateAffidavit([/* request per docs */]);
```
> Note: Document import requires `apikey` in the **query string** (per docs). The client methods accept an optional override if you want to use a different key than the one configured on the facade.

## Environment variables
- `INSCIPHER_BASE_URI` (default: https://surpluslines.inscipher.com)
- `INSCIPHER_API_KEY`
- `INSCIPHER_BEARER`
- `INSCIPHER_ACCEPT` (default application/json)

## Notes
- Rate limit: up to 10,000 requests per API key per minute (InsCipher docs). Client retries on 429 with backoff.
- JSON only.
