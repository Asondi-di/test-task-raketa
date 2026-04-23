<?php

declare(strict_types = 1);

namespace Raketa\BackendTestTask\Repository;

use Raketa\BackendTestTask\Domain\Cart;
use Raketa\BackendTestTask\Domain\Exception\StorageUnavailableException;
use Raketa\BackendTestTask\Infrastructure\ConnectorFacade;
use Raketa\BackendTestTask\Infrastructure\RedisConnectionConfig;

final class RedisCartStorage extends ConnectorFacade implements CartStorageInterface
{
    public function __construct(string $host, int $port, ?string $password)
    {
        parent::__construct(new RedisConnectionConfig($host, $port, $password, 1));
        parent::build();
    }

    public function save(string $sessionId, Cart $cart): void
    {
        try {
            $this->connector->set($this->makeCartKey($sessionId), $cart);
        } catch (\Throwable $e) {
            throw new StorageUnavailableException('Unable to save cart', (int)$e->getCode(), $e);
        }
    }

    public function get(string $sessionId): ?Cart
    {
        try {
            return $this->connector->get($this->makeCartKey($sessionId));
        } catch (\Throwable $e) {
            throw new StorageUnavailableException('Unable to load cart', (int)$e->getCode(), $e);
        }
    }

    private function makeCartKey(string $sessionId): string
    {
        return 'cart:' . $sessionId;
    }
}