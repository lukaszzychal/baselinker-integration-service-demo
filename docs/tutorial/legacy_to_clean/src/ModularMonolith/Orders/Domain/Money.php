<?php

declare(strict_types=1);

namespace App\ModularMonolith\Orders\Domain;

/**
 * Value Object reprezentujący pieniądze.
 * Stan jest niezmienny (immutable).
 */
final class Money
{
    public function __construct(
        public readonly int $amount,
        public readonly string $currency = 'PLN'
    ) {
        if ($amount < 0) {
            throw new \InvalidArgumentException('Kwota nie może być mniejsza od zera.');
        }
    }
}
