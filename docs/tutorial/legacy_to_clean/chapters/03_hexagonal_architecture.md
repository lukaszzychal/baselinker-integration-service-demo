# Moduł 3: Clean Architecture / Hexagonal - Porty i Adaptery w Praktyce

W Module 2 skupiliśmy się na ochronie reguł biznesowych za pomocą Taktycznego DDD (Tworząc obiekty `Money` i `Order`). Jednak nawet najlepiej chroniona domena musi komunikować się ze światem zewnętrznym – zapisywać dane do bazy i pobierać je z API zewnętrznego serwisu. 

Jak to zrobić, nie niszcząc hermetyzacji domeny i nie popadając z powrotem w *Tight Coupling* z MySQL czy cURL-em? Z pomocą przychodzi **Architektura Czysta (Clean Architecture)** bazująca na koncepcji **Architektury Heksagonalnej (Portów i Adapterów)**.

## 3.1 Odwrócenie Zależności (Dependency Inversion Principle)

Zasada DIP z kanonu SOLID głosi, że "Moduły wysokopoziomowe (Domena) nie powinny zależeć od modułów niskopoziomowych (Infrastruktury). Oba powinny zależeć od abstrakcji (Interfejsów)."

**Analiza Błędu Błota:**
W `SpagettiOrderProcessor` klasa aplikacyjna dzwoniła bezpośrednio do cURL i tworzyła `new PDO()`.
```php
// BŁĄD (Tight Coupling): Wysoki Poziom -> zależy bezpośrednio -> od Niskiego Poziomu
$db = new PDO(...);
```

**Rozwiązanie w Architekturze Heksagonalnej:**
Tworzymy koncepcję **Heksagonu**. Wewnątrz heksagonu (w centrum) znajduje się nasza Domena i Przypadki Użycia (Use Cases). Zewnętrzna krawędź heksagonu wystawia gniazdka na podłączenie urządzeń. Te "gniazdka" nazywamy **Portami**. 

Interfejs zdefiniowany _wewnątrz_ naszej warstwy biznesowej mówi, czego ta warstwa wymaga:
```php
namespace App\ModularMonolith\Orders\Application\UseCase;

interface OrderProviderInterface {
    /** @return IntegrationOrderDTO[] */
    public function fetchRecentOrders(string $marketplace): array;
}
```

Teraz nasz przypadek użycia (Application Service) posługuje się tylko tym Portem:
```php
class ImportOrdersUseCase {
    // Konstruktor przyjmuje PORT, a nie cURL czy BaselinkerClient
    public function __construct(private OrderProviderInterface $provider) {}
    
    public function execute() {
        // Biznes zadowala się dostarczonym kontraktem abstrakcji.
        $orders = $this->provider->fetchRecentOrders('allegro');
    }
}
```

## 3.2 Tworzenie Adaptera Niskopoziomowego (Driven Adapters)

Nasza logika biznesowa `ImportOrdersUseCase` teraz krzyczy: **"Potrzebuję instancji klasy, która zapewni mi dostarczenie interfejsu OrderProviderInterface"**. Framework Dependency Injection szuka tego dla niej.

My jako programiści przechodzimy do "brudnego katalogu" (np. `src/ModularMonolith/Orders/Infrastructure`) i piszemy klasę podpinającą się do wtyczki, zwaną **Adapterem**.

```php
namespace App\ModularMonolith\Orders\Infrastructure;

use App\ModularMonolith\Orders\Application\UseCase\OrderProviderInterface;

// Ta klasa "przystosowuje" zewnętrzne API Baselinkera do wymogów Naszego Aplikacyjnego Portu (Interfejsu).
class BaselinkerRestOrderProvider implements OrderProviderInterface 
{
    public function __construct(private BaselinkerClientInterface $client) {}

    public function fetchRecentOrders(string $marketplace): array
    {
        // 1. Dzwonimy do REST API (brudna robota cURL)
        $rawArray = $this->client->getOrders(new \DateTime('-1 day'), ['source' => $marketplace]);
        
        // 2. Mapujemy brudną tablicę JSON na naszą strukturę DTO (Data Transfer Object)
        return array_map(fn($o) => new IntegrationOrderDTO(...), $rawArray);
    }
}
```

## 3.3 Testowanie bez infrastruktury

Największą i najbardziej oszałamiającą korzyścią wzorca Portów i Adapterów jest **Testability (Testowalność)**. 

Chcesz otestować skomplikowany `ImportOrdersUseCase`, który w przypadku N+1 musi odrzucać duplikaty z bazy i wyodrębniać unikatowe encje biznesowe, walidując kwoty "Total Amount" i odrzucając ujemne (jak nakazaliśmy w DDD).

W starym monolicie błotnym "Spagetti" musiałbyś stworzyć Docker Compose z MySQl, zbudować połączenia API i rzucać prawdziwymi asercjami o bazę, które wykonałyby się na serwerach zewnętrznych, marnując API Tokeny.

W Architekturze Heksagonalnej tworzysz dla Testu **Fałszywy Adapter (Test Double / Mock / Stub)**:
```php
// Tworzymy na szybko fejkowe "wtyczki" testowe do obu PORTÓW (bazy i API)
$mockApiAdapter = new class implements OrderProviderInterface {
    public function fetchRecentOrders(string $marketplace): array {
        return [ new IntegrationOrderDTO('O123', 'fake', 1000, 'test@test.pl') ];
    }
};

$mockDatabaseAdapter = new class implements OrderRepositoryInterface {
   // Zwraca pustą bazę
    public function findExistingExternalIds(array $ids): array {
        return []; 
    }
    public function saveBulk(array $orders): void { /* Nie robi nic prawdziwego ze stosem TCP SQL */ }
};

// Testujemy 100% CZYSTĄ LOGIKĘ BIZNESOWĄ w pamięci podręcznej RAM w 1 milisekundę!
$useCase = new ImportOrdersUseCase($mockApiAdapter, $mockDatabaseAdapter, ...);
$useCase->execute('allegro');
```

Z tak odciętym kodem możesz odpalić komendę Testowania ciągłego (np. w systemie CI/CD GitHub Actions) 10 tysięcy razy po przesłaniu Pull Requesta, po drodze nie zużywając centa procesora na Dockerowe silniki bazy danych. Twój Use Case opiera się na umowach, nie na sprzętach. 

To prawdziwa piękność Architektury Clean! A teraz upewnijmy się, jak pogodzić tego pięknego izolowanego tytana w kontekście większego systemu złożonego z wielu takich UseCase'ów z innymi Modułami systemowymi: Przejdźmy do -> **[Moduł 4: Modularny Monolit i Komunikacja (Event Driven)](04_modular_monolith.md)**
