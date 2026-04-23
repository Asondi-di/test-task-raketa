<?php

declare(strict_types = 1);

namespace Raketa\BackendTestTask\Repository;

use Psr\Log\LoggerInterface;
use Raketa\BackendTestTask\Domain\Cart;
use Raketa\BackendTestTask\Infrastructure\ConnectorFacade;
use Raketa\BackendTestTask\Infrastructure\RedisConnectionConfig;

class CartManager extends ConnectorFacade
{
    private ?LoggerInterface $logger = null;

    public function __construct(string $host, int $port, ?string $password)
    {
        parent::__construct(new RedisConnectionConfig($host, $port, $password, 1));
        parent::build();
    }

    public function setLogger(LoggerInterface $logger): void
    {
        $this->logger = $logger;
    }

    private function makeCartKey(string $sessionId): string
    {
        return 'cart:' . $sessionId;
    }

    public function saveCart(Cart $cart): void
    {
        try {
            $sessionId = session_id();
            $this->connector->set($this->makeCartKey($sessionId), $cart);
        } catch (\Throwable $e) {
            $this->logger?->error('Cart save failed', [
                'operation' => 'save_cart',
                'session_id' => session_id(),
                'cart_uuid' => $cart->getUuid(),
                'exception' => $e,
            ]);
        }
    }

    public function getCart(): ?Cart
    {
        try {
            return $this->connector->get($this->makeCartKey(session_id()));
        } catch (\Throwable $e) {
            $this->logger?->error('Cart load failed', [
                'operation' => 'get_cart',
                'session_id' => session_id(),
                'exception' => $e,
            ]);

            return null;
        }
    }
}
