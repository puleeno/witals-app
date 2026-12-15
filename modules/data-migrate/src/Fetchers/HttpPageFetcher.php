<?php

declare(strict_types=1);

namespace Modules\DataMigrate\Fetchers;

use Rake\Contracts\Http\HttpClientInterface;
use Modules\DataMigrate\Contracts\PageFetcherInterface;
use Modules\DataMigrate\Data\FetchResult;

/**
 * Strategy: fetch a page with the rake-php Symfony HTTP client adapter.
 */
final class HttpPageFetcher implements PageFetcherInterface
{
    /** @var HttpClientInterface|null */
    private $httpClient;

    /** @param array<string, mixed> $config */
    public function __construct(private readonly array $config) {}

    public function fetch(string $url): FetchResult
    {
        $client = $this->httpClient();
        $options = [
            'timeout' => (int) ($this->config['timeout'] ?? 30),
            'headers' => ['User-Agent' => 'WitalsDataMigrate/1.0'],
        ];

        try {
            $response = $client->get($url, $options);
        } catch (\Throwable $e) {
            return new FetchResult(0, null, $e->getMessage());
        }

        $status = $response->getStatusCode();
        $body = $response->getBody();
        if (!is_string($body)) {
            $body = '';
        }

        if ($status < 200 || $status >= 300) {
            return new FetchResult($status, null, "HTTP {$status}");
        }

        return new FetchResult($status, $body);
    }

    private function httpClient(): HttpClientInterface
    {
        if (!empty($this->config['http_client'])) {
            return $this->config['http_client'];
        }

        if ($this->httpClient === null) {
            $this->httpClient = new \Rake\Http\SymfonyHttpClientAdapter();
        }

        return $this->httpClient;
    }
}
