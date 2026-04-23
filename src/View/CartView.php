<?php

declare(strict_types = 1);

namespace Raketa\BackendTestTask\View;

use Raketa\BackendTestTask\Domain\Cart;
use Raketa\BackendTestTask\Repository\ProductRepository;

readonly class CartView
{
    public function __construct(
        private ProductRepository $productRepository,
    ) {
    }

    public function toArray(Cart $cart): array
    {
        $data = [
            'uuid' => $cart->getUuid(),
            'customer' => [
                'id' => $cart->getCustomer()->getId(),
                'name' => implode(' ', [
                    $cart->getCustomer()->getLastName(),
                    $cart->getCustomer()->getFirstName(),
                    $cart->getCustomer()->getMiddleName(),
                ]),
                'email' => $cart->getCustomer()->getEmail(),
            ],
            'payment_method' => $cart->getPaymentMethod(),
        ];

        $items = $cart->getItems();
        $productMap = $this->productRepository->getByUuids(
            array_map(static fn ($item): string => $item->getProductUuid(), $items),
        );

        $totalMinor = 0;
        $data['items'] = [];
        foreach ($items as $item) {
            $itemPriceMinor = $this->toMinor($item->getPrice());
            $itemTotalMinor = $itemPriceMinor * $item->getQuantity();
            $totalMinor += $itemTotalMinor;
            $product = $productMap[$item->getProductUuid()] ?? null;

            $data['items'][] = [
                'uuid' => $item->getUuid(),
                'price' => $this->fromMinor($itemPriceMinor),
                'total' => $this->fromMinor($itemTotalMinor),
                'quantity' => $item->getQuantity(),
                'product' => $product ? [
                    'id' => $product->getId(),
                    'uuid' => $product->getUuid(),
                    'name' => $product->getName(),
                    'thumbnail' => $product->getThumbnail(),
                    'price' => $product->getPrice(),
                ] : null,
            ];
        }

        $data['total'] = $this->fromMinor($totalMinor);

        return $data;
    }

    private function toMinor(string $value): int
    {
        $normalized = number_format((float)$value, 2, '.', '');

        return (int)str_replace('.', '', $normalized);
    }

    private function fromMinor(int $minor): string
    {
        return number_format($minor / 100, 2, '.', '');
    }
}
