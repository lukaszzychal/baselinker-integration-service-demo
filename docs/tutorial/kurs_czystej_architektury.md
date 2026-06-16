# Kurs czystej architektury: Od "działającego kodu" do "dobrego systemu"

Ten podręcznik powstał na bazie analizy Twojego projektu `baselinker-integration-service-demo`. Przeprowadzi Cię krok po kroku przez najważniejsze koncepcje, które odróżniają kod po prostu "spełniający wymagania funkcjonalne" od kodu, który jest skalowalny, bezpieczny i gotowy na zmiany (tzw. Enterprise level).

---

## Moduł 1: Bogata Domena vs Anemiczna Domena (DDD)

### Teoria
W Twoim kodzie klasa `Order` była przykładem **Anemicznego Modelu Domeny**. Oznacza to, że była jedynie zbiorem właściwości (ang. *properties*) i prostych typów (string, int), sterowanych z zewnątrz przez inne serwisy (np. to `FetchOrdersHandler` decydował co i jak ma być przypisane). 

**Domain-Driven Design (DDD)** mówi, że serce Twojej aplikacji (Domena) powinno chronić własnej spójności. Nie używamy gołych typów podstawowych (tzw. "Primitive Obsession") do skomplikowanych koncepcji biznesowych. Pieniądze to nie jest po prostu `string $totalAmount` ani `float`. Pieniądze mają kwotę i walutę, nie mogą być ujemne przy zamówieniu, i podlegają określonym zasadom matematycznym.

Do ich reprezentacji służą **Value Objects (Obiekty Wartości)** - małe klasy z niezmiennym stanem (immutable), które upewniają się, że dana wartość jest zawsze prawidłowa z punktu widzenia biznesu.

### 📝 Ćwiczenie 1: Wdrażanie Value Object
**Cel:** Przerobienie atrybutu `$totalAmount` w encji `Order` z prymitywnego typu `string` na strukturę `Money`.

1. Stwórz katalog `src/Domain/ValueObject`.
2. Stwórz nową, niezmienną klasę (readonly) `Money`.
3. Zdefiniuj w niej prywatne pole `int $amount` (tzw. *minor units*, czyli w przypadku PLN będą to grosze) oraz `string $currency` (domyślnie 'PLN').
4. Dodaj do konstruktora walidację: jeśli `$amount < 0`, wyrzuć wyjątek biznesowy (np. `InvalidArgumentException('Kwota zamówienia nie może być mniejsza od zera');`).
5. Przebuduj klasę `App\Entity\Order`, aby przyjmowała instancję `Money` zamiast `string $totalAmount`. Pomyśl, jak wygenerować i ukryć setter, bazując na właściwościach tego obiektu wartości.

---

## Moduł 2: Odwrócenie Zależności (Złota zasada SOLID - zasada "D") i Architektura Heksagonalna

### Teoria
W pierwotnym podejściu wstrzykiwałeś `BaselinkerClientInterface` bezpośrednio do Handlera obsługującego logikę biznesową. Problem pojawia się w momencie, w którym firma poprosiłaby Cię o dorobienie drugiej, kompletnie innej integracji na identycznych zasadach - z platformą Shopify lub bezpośrednio z Allegro.

Logika biznesowa Aplikacji nie powinna wiedzieć, skąd pobierane są zamówienia. To infrastruktura powinna dostosowywać się do tego, czego oczekuje logika.
Do rozwiązania tego używa się koncepcji **Portów i Adapterów**.

* **Port** (Interfejs): Stoi na straży i określa czego aplikacja/logika używa i "wymaga". Należy do warstwy Aplikacji/Domeny. (np. `getOrderData(): array`)
* **Adapter** (Implementacja): Pasuje do wtyczki, ukrywa szczegóły implementacyjne konkretnej usługi za ujednoliconym Portem.

### 📝 Ćwiczenie 2: Abstrakcja Zewnętrznego Dostawcy
**Cel:** Stworzenie systemu uniwersalnego dostarczania zamówień (Port + Adapter), by uniezależnić core od Baselinkera.

1. W warstwie logiki (np. `src/Application/Port` lub `src/Integration/Port`) wymyśl i stwórz interfejs np. `OrderProviderInterface`. Powinien deklarować jedną metodę, która zwraca np. `/** @return OrderDTO[] */ public function fetchRecentOrders(): array;`.
2. Stwórz klasę `BaselinkerOrderProvider` (twój pierwszy Adapter) w warstwie Infrastruktury, która *implementuje* powyższy interfejs.
3. Wstrzyknij *do tego Adaptera* `BaselinkerClientInterface` oraz Mapper. Uprość zadanie - ten "pośrednik" niech pod spodem wzywa API Baselinkera, a na zewnątrz wyrzuca tylko czyste wewnętrzne struktury aplikacji (`OrderDTO`).
4. Uruchom kontener Dependency Injection w konfiguracji (`services.yaml`), przypinając główny alias interfejsu do tej nowej klasy. Następnie wywołaj w Handlerze wyłącznie `OrderProviderInterface`.

---

## Moduł 3: Zasada Jednej Odpowiedzialności (SRP - Pierwsza litera SOLID)

### Teoria
Największy ciężar u Ciebie niósł plik `FetchOrdersHandler.php`. Był odpowiedzialny za absolutnie cały potok zachowań aplikacji.
Handler w Czystej Architekturze w połączeniu z systemami kolejkowymi takimi jak CQRS/Symfony Messenger ma pełnić wyłączną funkcję **odbiornika komendy z infrastruktury transportowej**. Tyle!

Cały biznesowy proces "synchronizowania zamówień" powinien sprowadzać się do Use Case'u (przypadku użycia) / Application Service'u, mającego idealnie opisaną sekwencję kroków. 
Każdy krok ma opisać "Co się dzieje?", ukrywając to "Jak to się dzieje?".

### 📝 Ćwiczenie 3: Odklejenie Logiki od Handlera
**Cel:** Skierować całą procesję przepływu danych do specjalnego koordynatora (serwisu UseCase).

1. W klasie `ImportMarketplaceOrdersUseCase` (nowy Use Case) napisz proces:
    - *Pobranie nowych zamówień w formie DTO we wstrzykniętego `OrderProviderInterface` z poprzedniego ćwiczenia.*
    - *Sprawdzenie w bazie, które identyfikatory (z tych pobranych) już w niej istnieją wstrzykniętym repozytorium.*
    - *Odfiltrowanie na poziomie zmiennych w języku PHP tych istniejących duplikatów.*
    - *Przekazanie nowych, unikalnych do nowej metody np. `saveBulk` na poziomie Repozytorium.*
2. Zmodyfikuj `FetchOrdersHandler`. Niech po prostu wykonuje `__invoke(FetchOrders $message)` tak, aby z message wyciągnąć np. parametr z markeplace, i przekazać ten marketplace bezpośrednio i bezmyślnie wywołując: `$this->importMarketplaceOrdersUseCase->execute($marketplace)`. Żadnych ifów, czysty routing zadań.

---

## Moduł 4: N+1 Zapytań - Zabójca Skalowalności i Przychodu

### Teoria
Dlaczego zapytania w pętli nie skalują się? Działanie tego kodu przy masowych akcjach (skoki świąteczne w E-Commerce na 20.000 zamówień w jednym cyklu wywołania worker'a):
Dla obróbki takich 20.000 list, Twój kod w `foreach` uderzał w bazę o nazwie "Order" 20 tysięcy razy pojedynczym `SELECT`, aby sprawdzić czy encja istnieje.
A potem uderzał kolejne dziesiątki tysięcy razy wywołując `$repository->save($order, true)`, co w Doctrine wymusza kosztowny i ciężki `flush()` powodujący spadek transakcji do natywnego mechanizmu zapisującego na serwer MySQL na każdym z 20.000 rzutów pod rząd. Aplikacja uległaby tzw. *Timeout'owi*.

W wielkiej skali bazy danych pytań nie zadaje się sztuka po sztuce. Pytania sprowadza się do rzutu workiem zmiennych i oczekiwaniem jednego wspólnego wyniku, oraz wrzucania paczek danych - a nie każdego wiersza osobnym listem.

### 📝 Ćwiczenie 4: Bulk Operations
**Cel:** Przebudowa mechaniki zapisu bazy pod dużą ilość danych. Rozwiązanie to oszczędza 95% transferu pakietów!

1. Na poziomie warstwy biznesowej w przygotowanym już `OrderRepositoryInterface`, stwórz w interfejsie metodę `public function findExistingExternalIds(array $externalIds): array;`.
2. W Adapterze tego Repo (np. tam, gdzie natywnie styka się z Doctrine/DQL): Opracuj mechanikę DQL tak, by wystrzelić JEDNO szybkie zapytanie bazy:
```sql
SELECT o.externalId FROM App\Entity\Order o WHERE o.externalId IN (:externalIds)
```
Zwróci to natychmiastowo jedną macierz np. 5.100 stringów, zamiast iterować pętlą PHP x baz danych.
3. Zaopatrz Interface o metodę `public function saveBulk(array $orders): void;`.
4. Wykonuj `persist($order)` z Doctrine na całości tej Array listy po kolei, bez parametru zapisu, a instrukcję "wylania operacji z pamięci RAM do MySQL", czyli twardego `$entityManager->flush();`, wpisz jako finalne zarządzenie wykonujące się rygorystycznie RAZ pod koniec tej pętli!

---

**Podsumowanie:**
Przechodząc pomyślnie kroki z tego podręcznika nie tylko przepiszesz to demowe zadanie na najwyższy standard enterprise, ale bezpowrotnie zmienisz na lepsze swój proces myślowy dotyczący konstrukcji każdego budowanego i planowanego softu od jutra. Powodzenia w refaktoryzacji!
