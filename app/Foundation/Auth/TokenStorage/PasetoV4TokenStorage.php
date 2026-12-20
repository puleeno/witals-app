<?php

declare(strict_types=1);

namespace App\Foundation\Auth\TokenStorage;

use Witals\Framework\Contracts\Auth\TokenInterface;
use Witals\Framework\Contracts\Auth\TokenStorageInterface;
use DateTimeInterface;
use ParagonIE\Paseto\Keys\SymmetricKey;
use ParagonIE\Paseto\Protocol\Version4;
use ParagonIE\Paseto\ProtocolCollection;
use ParagonIE\Paseto\Builder;
use ParagonIE\Paseto\Parser;
use ParagonIE\Paseto\Exception\PasetoException;

/**
 * PASETO v4.local token storage (corrected parser API).
 */
class PasetoV4TokenStorage implements TokenStorageInterface
{
    protected SymmetricKey $key;

    public function __construct(string $secretKey)
    {
        if (ctype_xdigit($secretKey)) {
            $rawKey = hex2bin($secretKey);
        } else {
            $rawKey = $secretKey;
        }

        if (strlen($rawKey) !== 32) {
            $rawKey = hash('sha256', $secretKey, true);
        }

        $this->key = new SymmetricKey($rawKey);
    }

    public function load(string $tokenString): ?TokenInterface
    {
        try {
            $parser = Parser::getLocal($this->key, new ProtocolCollection(new Version4()));
            $token = $parser->parse($tokenString);

            $payload = $token->getClaims();
            $expiresAt = null;
            $expiresAtStr = $token->getExpiration();
            if ($expiresAtStr) {
                $expiresAt = new \DateTimeImmutable($expiresAtStr->format(DateTimeInterface::ATOM));
                if ($expiresAt < new \DateTimeImmutable()) {
                    return null;
                }
            }

            $customPayload = $payload['data'] ?? [];

            return new class($tokenString, $customPayload, $expiresAt) implements TokenInterface {
                public function __construct(
                    private string $id,
                    private array $payload,
                    private ?DateTimeInterface $expiresAt
                ) {}

                public function getID(): string { return $this->id; }
                public function getPayload(): array { return $this->payload; }
                public function getExpiresAt(): ?DateTimeInterface { return $this->expiresAt; }
            };
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function create(array $payload, ?DateTimeInterface $expiresAt = null): TokenInterface
    {
        $builder = Builder::getLocal($this->key, new Version4());

        $jti = bin2hex(random_bytes(16));
        $builder->set('jti', $jti);
        $builder->set('data', $payload);

        if ($expiresAt) {
            $builder->setExpiration($expiresAt);
        } else {
            $builder->setExpiration(new \DateTimeImmutable('+7 days'));
            $expiresAt = new \DateTimeImmutable('+7 days');
        }

        $tokenString = $builder->toString();

        return new class($tokenString, $payload, $expiresAt) implements TokenInterface {
            public function __construct(
                private string $id,
                private array $payload,
                private ?DateTimeInterface $expiresAt
            ) {}

            public function getID(): string { return $this->id; }
            public function getPayload(): array { return $this->payload; }
            public function getExpiresAt(): ?DateTimeInterface { return $this->expiresAt; }
        };
    }

    public function delete(TokenInterface $token): void
    {
        // Stateless.
    }
}