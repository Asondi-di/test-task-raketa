<?php

declare(strict_types = 1);

namespace Raketa\BackendTestTask\Controller;

use Nyholm\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Raketa\BackendTestTask\Domain\CartItem;
use Raketa\BackendTestTask\Domain\Exception\CartNotFoundException;
use Raketa\BackendTestTask\Domain\Exception\ProductNotFoundException;
use Raketa\BackendTestTask\Domain\Exception\StorageUnavailableException;
use Raketa\BackendTestTask\Repository\CartService;
use Raketa\BackendTestTask\Repository\ProductRepository;
use Raketa\BackendTestTask\View\CartView;
use Ramsey\Uuid\Uuid;

readonly class AddToCartController
{
    public function __construct(
        private ProductRepository $productRepository,
        private CartView $cartView,
        private CartService $cartService,
    ) {
    }

    public function get(RequestInterface $request): ResponseInterface
    {
        return $this->json(['message' => 'Method Not Allowed'], 405);
    }

    public function post(RequestInterface $request): ResponseInterface
    {
        try {
            $rawRequest = json_decode($request->getBody()->getContents(), true, 512, JSON_THROW_ON_ERROR);

            if (! is_array($rawRequest)) {
                return $this->json(['message' => 'Invalid JSON payload'], 400);
            }

            $productUuid = (string)($rawRequest['productUuid'] ?? '');
            $quantity = (int)($rawRequest['quantity'] ?? 0);

            if ($productUuid === '' || $quantity <= 0) {
                return $this->json(['message' => 'Invalid request payload'], 400);
            }

            $product = $this->productRepository->getByUuid($productUuid);

            $cart = $this->cartService->getCart();
            if ($cart === null) {
                throw new CartNotFoundException('Cart not found for current session');
            }

            $cart->addItem(new CartItem(
                Uuid::uuid4()->toString(),
                $product->getUuid(),
                $product->getPrice(),
                $quantity,
            ));

            $this->cartService->saveCart($cart);

            return $this->json([
                'status' => 'success',
                'cart' => $this->cartView->toArray($cart),
            ], 200);
        } catch (\JsonException) {
            return $this->json(['message' => 'Invalid JSON payload'], 400);
        } catch (ProductNotFoundException $e) {
            return $this->json(['message' => $e->getMessage()], 404);
        } catch (CartNotFoundException $e) {
            return $this->json(['message' => $e->getMessage()], 404);
        } catch (StorageUnavailableException $e) {
            return $this->json(['message' => $e->getMessage()], 503);
        }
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
