<?php

declare(strict_types=1);

namespace App\UseCase;

use App\DTO\OrderResponseDTO;
use App\Entity\Order;
use App\Repository\OrderRepositoryInterface;

final readonly class ListOrdersUseCase implements ListOrdersUseCaseInterface
{
    public function __construct(
        private OrderRepositoryInterface $repository,
    ) {
    }

    /**
     * @return OrderResponseDTO[]
     */
    public function execute(): array
    {
        $orders = $this->repository->findAll();

        return array_map(
            fn (Order $order) => new OrderResponseDTO(
                $order->id,
                $order->externalId,
                $order->marketplace,
                $order->customerName,
                $order->totalAmount,
                $order->createdAt->format(\DateTimeInterface::ATOM)
            ),
            $orders
        );
    }
}
