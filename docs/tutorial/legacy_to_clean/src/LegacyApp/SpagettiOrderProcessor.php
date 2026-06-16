<?php

declare(strict_types=1);
/**
 * TO JEST CELOWO BARDZO ZŁY KOD - BIG BALL OF MUD
 * Monolityczny skrypt robiący wszystko naraz.
 * Znajdziesz tu:
 * - Brak zasady SRP (Single Responsibility Principle)
 * - Bezpośrednie odpytywanie bazy w pętli (N+1)
 * - Mieszanie warstwy widoku z logiką biznesową i zapytaniami API
 * - Silne powiązanie z konkretnymi dostawcami (np. cURL wklejony prosto do metody)
 * - Brak walidacji i anemiczną domenę (wszystko to proste tablice/zmienne)
 * - Hardcodowane dane dostępowe.
 */

namespace App\LegacyApp;

class SpagettiOrderProcessor
{
    private $db;

    public function __construct()
    {
        // HARDCODOWANA BAZA DANYCH - Brak wstrzykiwania zależności (DI)
        $this->db = new \PDO('mysql:host=localhost;dbname=shop', 'root', 'password');
    }

    public function processAllOrdersAndSendEmailsAndPrintHtml()
    {
        echo '<h1>Importing Orders...</h1>';

        // BEZPOŚREDNIE WYWOŁANIE API - Totalny brak abstrakcji
        $ch = curl_init('https://api.baselinker.com/connector.php');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, [
            'method' => 'getOrders',
            'parameters' => json_encode(['date_from' => time() - 86400]),
        ]);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['X-BLToken: SECRET_TOKEN_123']);
        $response = curl_exec($ch);
        curl_close($ch);

        $data = json_decode($response, true);

        if (!isset($data['orders'])) {
            echo "<p style='color:red'>Failed to fetch orders</p>";

            return;
        }

        $orders = $data['orders'];
        $processedCount = 0;

        // PROBLEM N+1 ZAPYTAŃ: iteracja i SQL w pętli
        foreach ($orders as $order) {
            $orderId = $order['order_id'];
            $marketplace = $order['order_source'];
            $email = $order['email'];

            // Zapytanie SELECT dla KADŻEGO zamówienia w pętli!
            $stmt = $this->db->prepare('SELECT id FROM orders WHERE external_id = ? AND source = ?');
            $stmt->execute([$orderId, $marketplace]);

            if ($stmt->fetch()) {
                echo "<p>Order $orderId already exists. Skipping.</p>";
                continue;
            }

            // OBLICZENIA BIZNESOWE WYMIESZANE Z KODEM BAZY DANYCH
            $total = 0;
            if (isset($order['products'])) {
                foreach ($order['products'] as $product) {
                    $total += $product['price'] * $product['quantity'];
                }
            }
            $total += $order['delivery_price'] ?? 0;

            // ZAPYTANIE INSERT W PĘTLI
            $insertStmt = $this->db->prepare(
                "INSERT INTO orders (external_id, source, total_amount, customer_email, status) VALUES (?, ?, ?, ?, 'NEW')"
            );
            $insertStmt->execute([$orderId, $marketplace, $total, $email]);

            // WYSYŁANIE MAILA W ŚRODKU OPERACJI BAZODANOWYCH! (Brak zdarzeń, asynchroniczności)
            mail(
                $email,
                'Twoje zamówienie zostało przyjęte',
                'Dziękujemy za zakupy. Kwota: ' . $total
            );

            // LOGIKA PREZENTACJI (View) WMIESZANA W DOMENĘ
            echo "<div style='border: 1px solid black; padding: 10px; margin: 5px;'>";
            echo "Dodano zamówienie: $orderId, Kwota: $total";
            echo '</div>';

            ++$processedCount;
        }

        echo "<h2>Zakończono! Przetworzono $processedCount nowych zamówień.</h2>";
    }
}
