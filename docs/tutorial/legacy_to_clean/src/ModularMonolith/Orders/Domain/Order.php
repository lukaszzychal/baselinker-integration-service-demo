<?php

declare(strict_types=1);

namespace App\ModularMonolith\Orders\Domain;

/**
 * Encja Zamówienia.
 * Posiada tożsamość, reguły i korzysta z bogatego modelu operacji (VO) zamiast anemicznych typów.
 */
class Order
{
    private string $id;
    private string $externalId;
    private string $marketplace;
    private Money $totalAmount;
    private string $customerEmail;
    private string $status;

    public function __construct(
        string $externalId,
        string $marketplace,
        Money $totalAmount,
        string $customerEmail
    ) {
        // Reguły biznesowe
        if (empty($externalId) || empty($marketplace)) {
            throw new \InvalidArgumentException('Brakuje ID lub Marketplace.');
        }

        $this->id = uniqid(); // symulacja UUID
        $this->externalId = $externalId;
        $this->marketplace = $marketplace;
        $this->totalAmount = $totalAmount;
        $this->customerEmail = $customerEmail;
        $this->status = 'NEW';
    }

    public function getCustomerEmail(): string
    {
        return $this->customerEmail;
    }

    // Zamiast setterów, dedykowane metody akcji biznesowej
    public function markAsPaid(): void
    {
        if ('CANCELLED' === $this->status) {
            throw new \DomainException('Nie można opłacić anulowanego zamówienia.');
        }
        $this->status = 'PAID';
    }
}
