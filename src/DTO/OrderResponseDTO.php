<?php

declare(strict_types=1);

namespace App\DTO;

final readonly class OrderResponseDTO implements \JsonSerializable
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

    /**
     * Public API keys are snake_case, independent of PHP property names.
     *
     * @return array<string, int|string|null>
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'external_id' => $this->externalId,
            'marketplace' => $this->marketplace,
            'customer_name' => $this->customerName,
            'total_amount' => $this->totalAmount,
            'created_at' => $this->createdAt,
        ];
    }
}
