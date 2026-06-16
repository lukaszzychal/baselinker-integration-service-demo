<?php

declare(strict_types=1);

namespace App\Controller;

use App\UseCase\GetOrderUseCaseInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/orders/{id}', name: 'api_orders_show', methods: ['GET'], requirements: ['id' => '\d+'])]
class GetOrderController extends AbstractController
{
    public function __construct(
        private readonly GetOrderUseCaseInterface $useCase,
    ) {
    }

    public function __invoke(int $id): JsonResponse
    {
        $order = $this->useCase->execute($id);

        if (null === $order) {
            return new JsonResponse(['error' => 'Order not found'], Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse((array) $order);
    }
}
