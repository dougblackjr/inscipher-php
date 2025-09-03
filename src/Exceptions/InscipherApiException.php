<?php
namespace Tns\Inscipher\Exceptions;

final class InscipherApiException extends \RuntimeException
{
    public function __construct(string $message, private int $statusCode, private ?array $errorBody = null)
    {
        parent::__construct($message, $statusCode);
    }

    public static function fromHttp(int $status, string $body): self
    {
        $msg = "InsCipher API error";
        $data = json_decode($body, true);
        if (is_array($data)) {
            if (isset($data['message'])) {
                $msg = $data['message'];
            } elseif (isset($data['error'])) {
                $msg = is_string($data['error']) ? $data['error'] : json_encode($data['error']);
            } else {
                $msg = 'HTTP ' . $status;
            }
        } elseif (is_string($body) && trim($body) !== '') {
            $msg = trim($body);
        }
        return new self($msg, $status, is_array($data) ? $data : null);
    }

    public function getStatusCode(): int { return $this->statusCode; }
    public function getErrorBody(): ?array { return $this->errorBody; }
}
