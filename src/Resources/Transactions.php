<?php
namespace Tns\Inscipher\Resources;

use Tns\Inscipher\Http\BaseClient;

final class Transactions
{
    public function __construct(private BaseClient $client) {}

    public function importSingle(array $transaction): array
    {
        [, , $body] = $this->client->request('POST', '/api/v2/single/transaction', json: $transaction);
        return $this->decode($body);
    }

    public function importBatch(array $payload): array
    {
        [, , $body] = $this->client->request('POST', '/api/v4/transaction', json: $payload);
        return $this->decode($body);
    }

    public function getBatchResults(string $batchId): array
    {
        [, , $body] = $this->client->request('GET', '/api/v4/transaction-import-results.json', query: ['batch_id' => $batchId]);
        return $this->decode($body);
    }

    public function getStatus(?int $transactionId = null, ?string $invoiceNumber = null): array
    {
        $query = [];
        if ($transactionId !== null) $query['transaction_id'] = $transactionId;
        if ($invoiceNumber !== null) $query['invoice_number'] = $invoiceNumber;
        if (!$query) throw new \InvalidArgumentException('Provide transactionId or invoiceNumber.');
        [, , $body] = $this->client->request('GET', '/api/v1/get-transaction-status.json', query: $query);
        return $this->decode($body);
    }

    public function search(array $filters, int $page = 1): array
    {
        [, , $body] = $this->client->request('POST', '/api/v1/search-transactions', query: ['page' => $page], json: $filters);
        return $this->decode($body);
    }

    private function decode(string $body): array
    {
        $data = json_decode($body, true);
        return is_array($data) ? $data : [];
    }
}
