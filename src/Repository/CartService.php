<?php

declare(strict_types = 1);

namespace Raketa\BackendTestTask\Repository;

use Psr\Log\LoggerInterface;
use Raketa\BackendTestTask\Domain\Cart;
use Raketa\BackendTestTask\Domain\Exception\StorageUnavailableException;

final class CartService
{
    private ?LoggerInterface $logger = null;

    public function __construct(
        private CartStorageInterface $storage,
        private SessionProviderInterface $sessionProvider,
    ) {
    }

    public function setLogger(LoggerInterface $logger): void
    {
        $this->logger = $logger;
    }

    /**
     * @throws StorageUnavailableException
     */
    public function saveCart(Cart $cart): void
    {
        try {
            $this->storage->save($this->sessionProvider->getSessionId(), $cart);
        } catch (StorageUnavailableException $e) {
            $this->logger?->error('Cart save failed', [
                'operation' => 'save_cart',
                'session_id' => $this->sessionProvider->getSessionId(),
                'cart_uuid' => $cart->getUuid(),
                'exception' => $e,
            ]);

            throw $e;
        }
    }

    /**
     * @throws StorageUnavailableException
     */
    public function getCart(): ?Cart
    {
        try {
            return $this->storage->get($this->sessionProvider->getSessionId());
        } catch (StorageUnavailableException $e) {
            $this->logger?->error('Cart load failed', [
                'operation' => 'get_cart',
                'session_id' => $this->sessionProvider->getSessionId(),
                'exception' => $e,
            ]);

            throw $e;
        }
    }
}