<?php

declare(strict_types = 1);

namespace Raketa\BackendTestTask\Controller;

use Nyholm\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Raketa\BackendTestTask\View\ProductsView;

readonly class GetProductsController
{
    public function __construct(
        private ProductsView $productsView,
    ) {
    }

    public function get(RequestInterface $request): ResponseInterface
    {
        parse_str($request->getUri()->getQuery(), $queryParams);
        $category = (string)($queryParams['category'] ?? '');

        if ($category === '') {
            return $this->json(['message' => 'Category is required'], 400);
        }

        return $this->json($this->productsView->toArray($category), 200);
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
