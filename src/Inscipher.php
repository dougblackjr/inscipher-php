<?php
namespace Tns\Inscipher;

use Http\Discovery\Psr17FactoryDiscovery;
use Http\Discovery\Psr18ClientDiscovery;
use Psr\Http\Client\ClientInterface as HttpClient;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Log\LoggerInterface;
use Tns\Inscipher\Http\BaseClient;
use Tns\Inscipher\Resources\{Transactions, TaxCalculator, DiligentForms, Documents};

final class Inscipher
{
    public Transactions $transactions;
    public TaxCalculator $taxCalculator;
    public DiligentForms $diligentForms;
    public Documents $documents;

    public function __construct(BaseClient $base, ?string $apiKeyForDocuments = null)
    {
        $this->transactions = new Transactions($base);
        $this->taxCalculator = new TaxCalculator($base);
        $this->diligentForms = new DiligentForms($base);
        $this->documents = new Documents($base, $apiKeyForDocuments);
    }

    public static function make(
        ?string $baseUri = null,
        ?string $apiKey = null,
        ?string $bearerToken = null,
        ?string $accept = 'application/json',
        ?HttpClient $http = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
        ?LoggerInterface $logger = null,
        int $maxRetries = 3,
        int $initialDelayMs = 250,
        ?string $apiKeyForDocuments = null
    ): self {
        $baseUri = $baseUri ?? getenv('INSCIPHER_BASE_URI') ?: 'https://surpluslines.inscipher.com';
        $apiKey = $apiKey ?? getenv('INSCIPHER_API_KEY') ?: null;
        $bearerToken = $bearerToken ?? getenv('INSCIPHER_BEARER') ?: null;
        $accept = $accept ?? getenv('INSCIPHER_ACCEPT') ?: 'application/json';

        $http = $http ?: Psr18ClientDiscovery::find();
        $requestFactory = $requestFactory ?: Psr17FactoryDiscovery::findRequestFactory();
        $streamFactory = $streamFactory ?: Psr17FactoryDiscovery::findStreamFactory();

        $base = new BaseClient(
            http: $http,
            requestFactory: $requestFactory,
            streamFactory: $streamFactory,
            baseUri: $baseUri,
            apiKey: $apiKey,
            bearerToken: $bearerToken,
            accept: $accept,
            logger: $logger,
            maxRetries: $maxRetries,
            initialDelayMs: $initialDelayMs
        );
        return new self($base, $apiKeyForDocuments ?? $apiKey);
    }
}
