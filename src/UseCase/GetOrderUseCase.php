<?php

declare(strict_types=1);

namespace App\UseCase;

use App\DTO\OrderResponseDTO;
use App\Repository\OrderRepositoryInterface;

final readonly class GetOrderUseCase implements GetOrderUseCaseInterface
{
    public function __construct(
        private OrderRepositoryInterface $repository,
    ) {
    }

    public function execute(int $id): ?OrderResponseDTO
    {
        $order = $this->repository->findById($id);

        if (null === $order) {
            return null;
        }

        return new OrderResponseDTO(
            $order->id,
            $order->externalId,
            $order->marketplace,
            $order->customerName,
            $order->totalAmount,
            $order->createdAt->format(\DateTimeInterface::ATOM)
        );
    }
}
