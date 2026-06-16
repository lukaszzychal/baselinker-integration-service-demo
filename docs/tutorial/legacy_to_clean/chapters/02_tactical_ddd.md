# Moduł 2: Domain-Driven Design i Ochrona Niezmienników (Tactical DDD)

Nasz `SpagettiOrderProcessor` z Modułu 1 ma jeden zasadniczy problem - steruje wszystkim jak marionetkami. Dane to tylko luźne tablice. Nazywamy to **Anemicznym Modelem (Anemic Domain Model)**.

W Czystej Architekturze z podejściem **Domain-Driven Design (Taktyczne DDD)** tworzymy kod tak, aby sam w sobie opisywał biznes, stanowił ochronę wartości nadrzędnych dla firmy (tzw. Invariants / Niezmienników) i odzwierciedlał procesy (Ubiquitous Language - Język Wszechobecny).

## 2.1 Koniec "Obsesji Prostych Typów" (Primitive Obsession)

Spójrzmy na tradycyjny sposób dodawania danych:
```php
$amount = 120.50; // Jaka to waluta? Czy 120.50 to dużo, mało? A może -10.00 to zniżka, czy błąd systemu?
$currency = 'PLN';
// W głębi kodu...
$total = $amount + 10; // Czym jest 10? Dodajesz 10 gr czy 10 PLN do 120.50 podanych jako float?
```

Natywne typy (`float`, `int`, `string`) niosą za sobą zero wiedzy biznesowej. Próba operacji na floatach prowadzi do katastrofalnego błędów zaokrągleń na produkcji wygenerowanych przez binarną kompresję 64-bitową (0.1 + 0.2 = 0.30000000000000004).

Rozwiązaniem jest wzorzec konstrukcyjny **Value Object (Obiekt Wartości)**.

### Budujemy klasę `Money`
```php
<?php
namespace App\ModularMonolith\Orders\Domain;

final class Money
{
    // Konstruktor przyjmuje wartość CAŁKOWITĄ reprezentującą grosze/centy (tzw. Minor units)
    public function __construct(
        public readonly int $amount,
        public readonly string $currency = 'PLN'
    ) {
        if ($amount < 0) {
            // Niezmiennik: Pieniądze w kontekście "Zarobku" (Ceny) nie mogą być ujemne na obiekcie.
            throw new \InvalidArgumentException('Kwota na zamówieniu nie może być ujemna.');
        }
    }

    public function add(Money $other): self
    {
        if ($this->currency !== $other->currency) {
            // Niezmiennik: Nie dodajemy Euro do Złotówek.
            throw new \InvalidArgumentException('Nie można dodawać różnych walut!');
        }
        
        // Zwraca NOWY obiekt. Obiekty Wartości z zasady są niemodyfikowalne (Immutable)!
        return new self($this->amount + $other->amount, $this->currency);
    }
}
```
**Zjawisko chroniące biznes**: Zamiast weryfikować po całej aplikacji, czy ktoś dobrze dodał liczbę, logika znajduje się zawsze i bezpiecznie w `Money`. Wymuszenia te tworzą mur, przez który programista-junior nie przeciśnie błędu do logiki opłacania zamówienia.

## 2.2 Encje i Agregaty (Entities & Aggregates)

Mając budulec z Value Objects, możemy zbudować dom biznesowy. Będzie nim klasa `Order`. Czym różni się od `Money`?
Pieniądze (100 PLN) są równe innym Pieniądzom (100 PLN). To "Obiekty Wartości". 
Zamówienie stworzone o godzinie 12 dla Pana Kaina nie jest tym samym, co Zamówienie stworzone o 12:00 dla Kaina, mimo posiadania tych samych produktów. Różnią je ID. To jest **Encja (Entity)**.

W Doctrine i symfony bardzo rzadko poprawnie rozgranicza się te wzorce. Standardowe encje ORMa to wybryk get/set, który z góry omija ochronę biznesu (tzw. wstrzykiwana baza do Domeny).

### Tworzymy solidną, bogatą Ochronną Encję `Order`
Przejdźmy do katalogu kodu Czystej Architektury z Modułu 3: `src/ModularMonolith/Orders/Domain/Order.php`.
```php
class Order
{
    private string $id;           // Unikatowe ID z bazy naszej aplikacji
    private string $externalId;   // Pojęcie biznesowe Baselinkera - trzymamy na zewnątrz
    private Money $totalAmount;   // Ochrona kwoty obiektem Money!
    private string $status;

    public function __construct(string $externalId, string $marketplace, Money $total, ...)
    {
        if (empty($externalId)) {
            throw new \InvalidArgumentException('Brak ID zewnętrznego. Złamanie niezmiennika.');
        }
        $this->externalId = $externalId;
        $this->totalAmount = $total;
        $this->status = 'NEW';
    }

    // Gdzie są settery typu setStatus('PAID')? Nie ma ich!
    // Stosujemy tzw. Task-Based Methods wyjęte z języka Wszechobecnego firmy:
    
    public function markAsPaid(): void
    {
        // Ochrona niezmienników (Invariants) -> nie pozwól opłacić wycofanego zamówienia
        if ($this->status === 'CANCELLED') {
            throw new \DomainException('Złamanie zasad logiki biznesowej: to anulowane.');
        }
        $this->status = 'PAID';
    }
}
```

Dlaczego brak `setStatus()` jest genialny? Jeśli masz klasyczny setter, każda inna klasa np. SpagettiHandler, HTTPController, CLI Command - na świecie, wszędzie od nowa zacznie dopytywać:
`if ($order->getStatus() !== 'CANCELLED') { $order->setStatus('PAID'); }`
Rozrzucasz te ify po 300 plikach.  
Mając "bogatą" encję (Rich Domain Model), po prostu gdziekolwiek wystosujesz polecenie biznesowe: `$order->markAsPaid()`, a w nim gwarantujemy, że obok zmiany statusu wystąpi walidacja. Jeśli "księgowa zarządzi nową procedurę zapłaty" - zmieniasz logikę **tylko i w jednym miejscu systemu pod Słońcem**.

## Zakończenie Modułu 2
Mając szczelną i obfitą w zaufanie Domenę (Moduły *Orders*), nie musimy już obawiać się o fałszywe stany logiki. Domena jednak nigdzie się nie zapisuje. Zniknie natychmiast po wykonaniu skryptu (reset PHP).

Musimy podpiąć prąd pod wybudowane tarcze obronne. O krokach z portami i budowaniem adapterów pod świat zewnętrzny napiszemy w kolejnym materiale: -> **[Moduł 3: Clean Architecture / Hexagonal - Porty i Adaptery w Praktyce](03_hexagonal_architecture.md)**
