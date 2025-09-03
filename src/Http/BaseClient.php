<?php
namespace Tns\Inscipher\Http;

use Psr\Http\Client\ClientInterface as HttpClient;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Log\LoggerInterface;
use Tns\Inscipher\Exceptions\InscipherApiException;

final class BaseClient
{
    public function __construct(
        private HttpClient $http,
        private RequestFactoryInterface $requestFactory,
        private StreamFactoryInterface $streamFactory,
        private string $baseUri = 'https://surpluslines.inscipher.com',
        private ?string $apiKey = null,
        private ?string $bearerToken = null,
        private ?string $accept = 'application/json',
        private ?LoggerInterface $logger = null,
        private int $maxRetries = 3,
        private int $initialDelayMs = 250
    ) {}

    public function request(string $method, string $path, array $query = [], ?array $json = null, ?array $headers = null): array
    {
        $uri = rtrim($this->baseUri, '/') . '/' . ltrim($path, '/');
        if (!empty($query)) {
            $uri .= (str_contains($uri, '?') ? '&' : '?') . http_build_query($query);
        }

        $req = $this->requestFactory->createRequest($method, $uri)
            ->withHeader('Content-Type', 'application/json');

        if ($this->accept) {
            $req = $req->withHeader('Accept', $this->accept);
        }

        if (!empty($this->apiKey)) {
            $req = $req->withHeader('apiKey', $this->apiKey);
        }
        if (!empty($this->bearerToken)) {
            $req = $req->withHeader('Authorization', 'Bearer ' . $this->bearerToken);
        }

        if ($headers) {
            foreach ($headers as $k => $v) {
                if ($v === null) {
                    // remove header
                    if ($req->hasHeader($k)) {
                        // simply overwrite with empty value to disable
                        $req = $req->withoutHeader($k);
                    }
                } else {
                    $req = $req->withHeader($k, $v);
                }
            }
        }

        if ($json !== null) {
            $payload = json_encode($json, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($payload === false) {
                throw new \InvalidArgumentException('Failed to encode JSON body.');
            }
            $req = $req->withBody($this->streamFactory->createStream($payload));
        }

        $attempt = 0;
        $delay = $this->initialDelayMs;
        do {
            $attempt++;
            try {
                $res = $this->http->sendRequest($req);
            } catch (\Throwable $e) {
                if ($attempt <= $this->maxRetries) {
                    $this->sleep($delay);
                    $delay *= 2;
                    $this->log('warning', 'HTTP error, retrying', ['attempt' => $attempt, 'error' => $e->getMessage()]);
                    continue;
                }
                throw $e;
            }

            $status = $res->getStatusCode();
            $headersResp = [];
            foreach ($res->getHeaders() as $k => $vals) {
                $headersResp[$k] = $vals;
            }
            $body = (string) $res->getBody();

            if ($status >= 200 && $status < 300) {
                return [$status, $headersResp, $body];
            }

            if (($status === 409 || $status === 429 || ($status >= 500 && $status <= 599)) && $attempt <= $this->maxRetries) {
                $this->log('notice', 'Retrying after status', ['status' => $status, 'attempt' => $attempt]);
                $this->sleep($delay);
                $delay *= 2;
                continue;
            }

            throw InscipherApiException::fromHttp($status, $body);

        } while ($attempt <= $this->maxRetries);

        throw new \RuntimeException('Unexpected request failure.');
    }

    private function sleep(int $ms): void
    {
        if ($ms > 0) usleep($ms * 1000);
    }

    private function log(string $level, string $message, array $context = []): void
    {
        if ($this->logger) {
            $this->logger->log($level, $message, $context);
        }
    }
}
