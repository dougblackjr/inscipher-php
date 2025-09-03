<?php
namespace Tns\Inscipher\Resources;

use Tns\Inscipher\Http\BaseClient;

final class Documents
{
    public function __construct(private BaseClient $client, private ?string $apiKey = null) {}

    public function importByInvoice(string $invoiceNumber, array $documents, ?string $apiKeyOverride = null): array
    {
        $query = [
            'useInvoiceNumber' => 1,
            'apikey' => $apiKeyOverride ?? $this->apiKey ?? ''
        ];
        if (empty($query['apikey'])) {
            throw new \InvalidArgumentException('Document import requires an API key in the query string.');
        }
        $path = sprintf('/api/v4/transaction/%s/document.json', rawurlencode($invoiceNumber));
        [, , $body] = $this->client->request('POST', $path, query: $query, json: $documents, headers: ['apiKey' => null]);
        return $this->decode($body);
    }

    public function importByTransactionId(int $transactionId, array $documents, ?string $apiKeyOverride = null): array
    {
        $query = ['apikey' => $apiKeyOverride ?? $this->apiKey ?? ''];
        if (empty($query['apikey'])) {
            throw new \InvalidArgumentException('Document import requires an API key in the query string.');
        }
        $path = sprintf('/api/v4/transaction/%d/document.json', $transactionId);
        [, , $body] = $this->client->request('POST', $path, query: $query, json: $documents, headers: ['apiKey' => null]);
        return $this->decode($body);
    }

    private function decode(string $body): array
    {
        $data = json_decode($body, true);
        return is_array($data) ? $data : [];
    }
}
