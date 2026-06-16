<?php

declare(strict_types=1);

namespace App\Controller;

use App\UseCase\ListOrdersUseCaseInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/orders', name: 'api_orders_list', methods: ['GET'])]
class ListOrdersController extends AbstractController
{
    public function __construct(
        private readonly ListOrdersUseCaseInterface $useCase,
    ) {
    }

    public function __invoke(): JsonResponse
    {
        $orders = $this->useCase->execute();

        return new JsonResponse([
            'orders' => $orders,
        ]);
    }
}
