<?php

declare(strict_types=1);

namespace App\UseCase;

use App\DTO\OrderResponseDTO;

interface ListOrdersUseCaseInterface
{
    /**
     * @return OrderResponseDTO[]
     */
    public function execute(): array;
}
