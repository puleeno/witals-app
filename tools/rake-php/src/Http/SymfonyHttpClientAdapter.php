<?php

namespace Rake\Http;

use Rake\Contracts\Http\HttpClientInterface;
use Rake\Contracts\Http\HttpResponseInterface;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface as SymfonyHttpClientInterface;

class SymfonyHttpClientAdapter implements HttpClientInterface
{
    protected SymfonyHttpClientInterface $client;

    public function __construct(array $defaultOptions = [])
    {
        $this->client = HttpClient::create($defaultOptions);
    }

    public function get(string $url, array $options = []): HttpResponseInterface
    {
        return $this->request('GET', $url, $options);
    }

    public function post(string $url, array $options = []): HttpResponseInterface
    {
        return $this->request('POST', $url, $options);
    }

    public function request(string $method, string $url, array $options = []): HttpResponseInterface
    {
        $response = $this->client->request($method, $url, $options);
        return new SymfonyHttpResponseAdapter($response);
    }
}
