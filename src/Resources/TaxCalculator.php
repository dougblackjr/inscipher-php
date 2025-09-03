<?php
namespace Tns\Inscipher\Resources;

use Tns\Inscipher\Http\BaseClient;

final class TaxCalculator
{
    public function __construct(private BaseClient $client) {}

    public function calculate(array $payload): array
    {
        [, , $body] = $this->client->request('POST', '/api/v2/tax-calculator/calculate-general-taxes', json: $payload);
        return $this->decode($body);
    }

    private function decode(string $body): array
    {
        $data = json_decode($body, true);
        return is_array($data) ? $data : [];
    }
}
