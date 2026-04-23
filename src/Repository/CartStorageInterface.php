<?php

declare(strict_types = 1);

namespace Raketa\BackendTestTask\Repository;

use Raketa\BackendTestTask\Domain\Cart;

interface CartStorageInterface
{
    public function save(string $sessionId, Cart $cart): void;

    public function get(string $sessionId): ?Cart;
}