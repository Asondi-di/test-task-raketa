<?php

declare(strict_types = 1);

namespace Raketa\BackendTestTask\Controller;

use Nyholm\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Raketa\BackendTestTask\Domain\Exception\StorageUnavailableException;
use Raketa\BackendTestTask\Repository\CartService;
use Raketa\BackendTestTask\View\CartView;

readonly class GetCartController
{
    public function __construct(
        public CartView $cartView,
        public CartService $cartService,
    ) {
    }

    public function get(RequestInterface $request): ResponseInterface
    {
        try {
            $cart = $this->cartService->getCart();
        } catch (StorageUnavailableException $e) {
            return $this->json(['message' => $e->getMessage()], 503);
        }

        if ($cart === null) {
            return $this->json(['message' => 'Cart not found'], 404);
        }

        return $this->json($this->cartView->toArray($cart), 200);
    }

    private function json(array $payload, int $status = 200): ResponseInterface
    {
        $response = new Response($status, [
            'Content-Type' => 'application/json; charset=utf-8',
        ]);
        $response->getBody()->write(
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );

        return $response;
    }
}
