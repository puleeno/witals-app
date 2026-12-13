<?php

namespace Rake\Http;

use Rake\Contracts\Http\HttpResponseInterface;
use Symfony\Contracts\HttpClient\ResponseInterface as SymfonyResponseInterface;

class SymfonyHttpResponseAdapter implements HttpResponseInterface
{
    protected SymfonyResponseInterface $response;

    public function __construct(SymfonyResponseInterface $response)
    {
        $this->response = $response;
    }

    public function getStatusCode(): int
    {
        return $this->response->getStatusCode();
    }

    public function getBody(): string
    {
        return $this->response->getContent();
    }

    public function getHeaders(): array
    {
        return $this->response->getHeaders();
    }

    public function isSuccessful(): bool
    {
        return $this->response->getStatusCode() >= 200 && $this->response->getStatusCode() < 300;
    }

    public function json(): array
    {
        $decoded = json_decode($this->getBody(), true);

        return is_array($decoded) ? $decoded : [];
    }
}
