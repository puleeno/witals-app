<?php

declare(strict_types=1);

namespace Modules\DataMigrate\Stores;

use Modules\DataMigrate\Contracts\DataStoreInterface;

/**
 * Strategy store: raw PDO connection. Supports mysql and postgresql
 * connections (selected via config driver).
 */
final class PdoDataStore implements DataStoreInterface
{
    private \PDO $pdo;
    private string $table;
    private string $driver;

    /**
     * @param array<string, mixed> $config
     *   driver, host, port, dbname, user, password, table (optional)
     */
    public function __construct(array $config)
    {
        $driver = (string) ($config['driver'] ?? 'mysql');
        $host = (string) ($config['host'] ?? '127.0.0.1');
        $port = (int) ($config['port'] ?? 3306);
        $dbname = (string) ($config['dbname'] ?? 'xanhvina');
        $user = (string) ($config['user'] ?? 'root');
        $password = (string) ($config['password'] ?? '');
        $this->table = (string) ($config['table'] ?? 'data_migrate');
        $this->driver = $driver;

        $dsn = match ($driver) {
            'mysql' => "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
            'pgsql' => "pgsql:host={$host};port={$port};dbname={$dbname}",
            default => throw new \InvalidArgumentException("Unsupported PDO driver: {$driver}"),
        };

        // ATTR_EMULATE_PREPARES is required for the pgsql driver so that
        // positional `?` placeholders can be bound via execute(array).
        $this->pdo = new \PDO($dsn, $user, $password, [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES => true,
        ]);

        $this->pdo->exec($this->createTableSql());
    }

    public function save(string $url, ?string $html, ?string $content, array $meta = []): bool
    {
        $status = (string) ($meta['status'] ?? 'ok');
        $httpStatus = isset($meta['http_status']) ? (int) $meta['http_status'] : null;
        $source = $meta['source'] ?? null;
        $fetchedAt = $meta['fetched_at'] ?? null;
        $createdAt = $meta['created_at'] ?? null;
        $updatedAt = $meta['updated_at'] ?? null;

        $columns = ['url', 'html', 'content', 'status', 'http_status', 'source', 'fetched_at', 'created_at', 'updated_at'];
        $params = [$url, $html, $content, $status, $httpStatus, $source, $fetchedAt, $createdAt, $updatedAt];

        if ($this->driver === 'mysql') {
            $updateClause = implode(', ', array_map(static fn (string $c) => "`{$c}`=VALUES(`{$c}`)", $columns));
            $sql = sprintf(
                "INSERT INTO `%s` (%s) VALUES (%s) ON DUPLICATE KEY UPDATE %s",
                $this->table,
                implode(', ', $columns),
                implode(', ', array_fill(0, count($columns), '?')),
                $updateClause
            );
        } else {
            $updateClause = implode(', ', array_map(static fn (string $c) => "{$c}=EXCLUDED.{$c}", $columns));
            $sql = sprintf(
                "INSERT INTO %s (%s) VALUES (%s) ON CONFLICT (url) DO UPDATE SET %s",
                $this->table,
                implode(', ', $columns),
                implode(', ', array_fill(0, count($columns), '?')),
                $updateClause
            );
        }

        $this->pdo->prepare($sql)->execute($params);

        return true;
    }

    private function createTableSql(): string
    {
        if ($this->driver === 'mysql') {
            return "CREATE TABLE IF NOT EXISTS `{$this->table}` (
                `id` bigint NOT NULL AUTO_INCREMENT,
                `url` varchar(512) NOT NULL,
                `html` longtext NULL,
                `content` longtext NULL,
                `status` varchar(32) NOT NULL DEFAULT 'ok',
                `http_status` int NULL,
                `source` varchar(32) NULL,
                `fetched_at` datetime NULL,
                `created_at` datetime NULL,
                `updated_at` datetime NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `{$this->table}_url_unique` (`url`)
            )";
        }

        return "CREATE TABLE IF NOT EXISTS {$this->table} (
            id bigserial PRIMARY KEY,
            url varchar(512) NOT NULL,
            html text,
            content text,
            status varchar(32) NOT NULL DEFAULT 'ok',
            http_status integer,
            source varchar(32),
            fetched_at timestamp,
            created_at timestamp,
            updated_at timestamp,
            CONSTRAINT {$this->table}_url_unique UNIQUE (url)
        )";
    }
}
