<?php

declare(strict_types=1);

namespace App\ModularMonolith\Orders\Application\UseCase;

use App\ModularMonolith\Orders\Domain\Money;
use App\ModularMonolith\Orders\Domain\Order;

/**
 * Serwis Aplikacyjny (Przypadek Użycia). To on dyktuje "Co się robi",
 * podczas gdy interfejsy zadeklarują tylko "przez kogo dostarczę prąd".
 *
 * Ten plik jest calkowicie oderwany od MySQL, cURL czy Mail().
 * Może być przetestowany jednostkowo w 5 milisekund podając w teście Mocki interfejsów (Mocks).
 */
class ImportOrdersUseCase
{
    public function __construct(
        private readonly OrderProviderInterface $orderProvider,
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly EventBusInterface $eventBus
    ) {
    }

    public function execute(string $marketplace): void
    {
        // 1. Zewnętrzne zapytanie odcięte abstrakcją.
        $newOrderDTOs = $this->orderProvider->fetchRecentOrders($marketplace);

        if (empty($newOrderDTOs)) {
            return;
        }

        // 2. Pobranie ID istniejących w 1 SZYBKIM KROKU! Recepta na problem N+1.
        $externalIds = array_map(fn ($dto) => $dto->externalId, $newOrderDTOs);
        $existingIds = $this->orderRepository->findExistingExternalIds($externalIds);

        // 3. Logika filtrowania z PHP, bez katowania bazy.
        $ordersToSave = [];
        $eventsToPublish = [];

        foreach ($newOrderDTOs as $dto) {
            if (\in_array($dto->externalId, $existingIds, true)) {
                continue; // Zamówienie odrzucone
            }

            // Utworzenie poprawnego modelu bogatego
            $order = new Order(
                $dto->externalId,
                $marketplace,
                new Money($dto->totalPriceCents),
                $dto->email
            );

            $ordersToSave[] = $order;

            // Rejestracja zdarzenia, że zamówienie wpadło. (Oddzielenie modułów!)
            $eventsToPublish[] = new OrderImportedEvent($order->getCustomerEmail());
        }

        // 4. Hurtem odkładamy do pamięci (bulk insert), a repozytorium samo zrobi raz "flush()".
        if (!empty($ordersToSave)) {
            $this->orderRepository->saveBulk($ordersToSave);

            // Emitujemy wydażenia (Event Driven Architecture!).
            // Obcy moduł "Notifications" zareaguje na te Eventy i na innym końcu
            // kontenera niezależnie wyśle maile powitalne.
            foreach ($eventsToPublish as $event) {
                $this->eventBus->dispatch($event);
            }
        }
    }
}
