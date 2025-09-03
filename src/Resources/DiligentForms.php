<?php
namespace Tns\Inscipher\Resources;

use Tns\Inscipher\Http\BaseClient;

final class DiligentForms
{
    public function __construct(private BaseClient $client) {}

    public function generateAffidavit(array $payload): array
    {
        [, , $body] = $this->client->request('POST', '/api/pdf-filing-affidavit/generate.json', json: $payload);
        return $this->decode($body);
    }

    private function decode(string $body): array
    {
        $data = json_decode($body, true);
        return is_array($data) ? $data : [];
    }
}
