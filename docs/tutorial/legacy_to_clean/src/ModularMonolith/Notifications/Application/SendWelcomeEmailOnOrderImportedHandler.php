<?php

declare(strict_types=1);

namespace App\ModularMonolith\Notifications\Application;

/**
 * Totalnie osobny moduł (Moduł Powiadomień).
 * Dzięki Event Busowi ta klasa nawet nie wie, skąd wzięło się to zamówienie!
 *
 * Reaguje na Domain Event o nazwie OrderImportedEvent (nasłuchuje)
 * i oddelegowuje zadanie do swojego infrastrukturalnego adaptera `NotificationSenderInterface` np. SMTP.
 */
class SendWelcomeEmailOnOrderImportedHandler
{
    public function __construct(
        private readonly NotificationSenderInterface $sender
    ) {
    }

    public function __invoke(OrderImportedEvent $event): void
    {
        $this->sender->sendSummaryEmail($event->customerEmail);

        // Brak echa "echo <div...>" w konsoli, ewentualnie LoggerInterface::info()
    }
}
