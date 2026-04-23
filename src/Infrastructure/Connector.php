<?php

declare(strict_types = 1);

namespace Raketa\BackendTestTask\Infrastructure;

use Raketa\BackendTestTask\Domain\Cart;
use Redis;
use RedisException;

class Connector
{
    public function __construct(
        private Redis $redis,
    ) {
    }

    /**
     * @throws ConnectorException
     */
    public function get(string $key): ?Cart
    {
        try {
            $raw = $this->redis->get($key);
            if ($raw === false) {
                return null;
            }

            $value = unserialize($raw, ['allowed_classes' => true]);

            return $value instanceof Cart ? $value : null;
        } catch (RedisException $e) {
            throw new ConnectorException('Connector get error', (int)$e->getCode(), $e);
        }
    }

    /**
     * @throws ConnectorException
     */
    public function set(string $key, Cart $value): void
    {
        try {
            $this->redis->setex($key, 24 * 60 * 60, serialize($value));
        } catch (RedisException $e) {
            throw new ConnectorException('Connector set error', (int)$e->getCode(), $e);
        }
    }

    public function has(string $key): bool
    {
        return $this->redis->exists($key) > 0;
    }
}
