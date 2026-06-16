<?php

declare(strict_types=1);

namespace App\DTO;

final readonly class OrderResponseDTO
{
    public function __construct(
        public ?int $id,
        public string $externalId,
        public string $marketplace,
        public string $customerName,
        public string $totalAmount,
        public string $createdAt,
    ) {
    }
}
