# Moduł 1: Anatomia Big Ball of Mud & Piekło Zależności

Każdy inżynier oprogramowania wcześniej czy później natrafia na projekt, w którym zmiana koloru przycisku w interfejsie powoduje awarię wysyłania e-maili. Ten fenomen to **Big Ball of Mud** (Wielka Kula Błota) – antywzorzec architektury oprogramowania charakteryzujący się absolutnym brakiem dostrzegalnej, przemyślanej struktury. 

Aby móc pisać świetny kod, najpierw musimy nauczyć się perfekcyjnie identyfikować i nazywać zjawiska charakteryzujące zły kod. 

Na potrzeby tego kursu wygenerowaliśmy referencyjny kod: plik `src/LegacyApp/SpagettiOrderProcessor.php`. Został on napisany tak koszmarnie, jak to tylko możliwe. Zastanówmy się, dlaczego jest on powodem bezsenności programistów.

## 1.1 Coupling (Sprzężenie) i Cohesion (Spójność)

Dwie podstawowe metryki pomiaru jakości w architekturze to C&C (Coupling i Cohesion):
- **Sprzężenie (Coupling)** mówi nam o tym, jak mocno jeden element oprogramowania (klasa/metoda) jest uzależniony od drugiego. Skrajnie *ciaste sprzężenie (Tight Coupling)* występuje, kiedy Atywne tworzenie wewnętrznych instancji wiąże moduły fizycznie.
- **Spójność (Cohesion)** informuje o tym, jak bardzo zawartość klasy należy logiką "do jednego wora". Klasa `Car` mająca metody `accelerate()` oraz `brake()` ma wysoką spójność. Klasa `Car`, w której jest funkcja `calculateEmployeeTaxes()`, ma spójność bliską zeru (robi nie to, do czego powstała).

**Diagnoza w kodzie `SpagettiOrderProcessor`**:
- **Coupling z Bazą Danych**: `new PDO('mysql:host=localhost(...)')` jest "zahardkodowane" w konstruktorze. Kod jest permanentnie przyssany do MySQL na porcie localhost. Co jeśli firma zmienia hosting? Co jeśli musisz napisać test jednostkowy? Nie da się uruchomić logiki pobierającej zamówienia bez działającego obok silnika MySQL. Sprzężenie jest tak silne, że paraliżuje rozwój.
- **Odrażająco niska Cohesion**: Klasa rzekomo służy do przetwarzania zamówień. Ciało metody (`processAllOrdersAndSendEmailsAndPrintHtml`) zajmuje się jednak renderingiem DOM (`echo "<h1>..."`), parsowaniem JSON z odpowiedzi cURL, wysyłką e-maili protokołem SMTP za pomocą wbudowanej funkcji `mail()` i przygotowywaniem surowych instrukcji SQL (INSERT Into).  To jest całkowicie zaprzeczenie pojęcia Spójności.

## 1.2 Naruszenie SRP (Single Responsibility Principle)

Pierwsza zasada SOLID mówi, że klasa powinna mieć "tylko jeden powód do zmiany" (Single Reason to Change, wykreowane przez Roberta C. Martina).  
*Ile powodów do zmiany ma nasz potworny moduł?*
1. Menedżer zarządził zmianę logotypu na stronie? Wymaga edycji klasy przetwarzającej zamówienia (zmiana widoku HTML).
2. Baselinker zmienił w API wersję v1 na v2 i adres z `.php` na `.json`? Wymaga edycji pliku.
3. Administrator zmienił protokół SMTP na zewnętrzny serwis Mailgun? Wymaga edycji pliku.
4. Analityk finansowy poprosił o zmianę sposobu dodawania VAT do podsumowania ceny? Wymaga edycji!

Edycja jednej potężnej ściany kodu przez 5 deweloperów z różnych działów prowadzi do niekończących się kolizji plików w systemie Git (Merge Conflicts) oraz wybuchu błędów, tzw. *Regression Bugs*.

## 1.3 Katastrofa Wydajnościowa Produckji: Problem zapytań N+1

Zanurzmy się na chwilę w kod operacyjny. W `SpagettiOrderProcessor.php` widzimy następującą strukturę:

```php
$data = json_decode($response, true);
$orders = $data['orders']; // Załóżmy, że Baselinker zwrócił 3000 zamówień.

foreach ($orders as $order) { // Pętla wykona się 3000 razy
    
    // 1 WYKONANIE:
    $stmt = $this->db->prepare("SELECT id FROM orders WHERE external_id = ?");
    $stmt->execute([$orderId, $marketplace]);
    
    if (...) continue;
    
    // 2 WYKONANIE:
    $insertStmt = $this->db->prepare("INSERT INTO orders (...)");
    $insertStmt->execute([...]);
}
```

Oprogramowanie komunikujące się z Bazą Danych to oprogramowanie sieciowe (Sieć I/O). Baza jest niezależnym deamonem (np. Serwerem MySQL).  Każdy pojedynczy `execute()` wiąże z oprogramowania polecenie, zamienia w pakiety TCP, leci "kablem" (lub stosem sieciowym systemu) do Serwera MySQL, ten go parsuje, tworzy odpowiedź, i kablem odpowiedź wraca do skryptu PHP. Cały ten skok (round-trip) zajmuje statycyznie ok ~1 milisekundy. 

Jeżeli API zwróci jednorazowo paczkę 3,000 nowych zamówień:
- Trzy tysiące pętli wywoła `SELECT`. (3,000 milisekund = 3 sekundy przesiadywania bezczynnie po stronie CPU)
- Jeżeli zamówienia są nowe, nastąpi `INSERT`. (Kolejne 3,000 zapytań = kolejne 3 sekundy opóźnień).

Razem 6 sekund tylko na zapytania w jednym procesie. Przy jednoczesnym odpaleniu tego worker'a dla 50 różnych szczytowych Klientów E-Commerce zasoby procesora ulegną wyczerpaniu w ciągu kilku minut (Connection Pool Exhaustion limit) a zdesperowany klient otrzyma błąd serwera. To zjawisko nazywamy w inżynierii **N+1 SQL Queries Problem**.

W następnych rozdziałach nauczymy się eliminować to masowym użyciem komend `WHERE id IN (...)` (tzw. zapytań hurtowych) oraz technik Bulk Inserting.

## 1.4 Testability (Brak Testowalności)

W idealnym świecie (TDD - Test Driven Development), przed wdrażaniem nowej wersji logiki wyliczającej sumaryczną kwotę do zapłaty wraz z dostawą, napisałbyś krótki test i puścił na swoim komputerze z komendą `phpunit`. 

Niestety, `SpragettiOrderProcessor` odpalając metodę:
1. Natychmiast uderzy prawdziwym strumieniem do produkcyjnego serwera API Baselinkera.
2. Zacznie wysyłać z Twojego lokalnego komputera do fałszywych uzytkowników emaile za pomocą realnej komendy `mail()`.
3. Skrypt rzuci fatal error - `Connection refused`, ponieważ klasa sama stworzyła sobie hardcodowe łącze MySQL, którego z pewnością nie przygotowałeś poprawnie pod ten specyficzny test (brak osobnej bazy in-memory dla testów pokroju Sqlite).

**Stan zastany to zabetonowany monolit niewybaczający błędów.**

## Zakończenie Modułu 1
Umiemy już zdiagnozować powód, dlaczego Legacy Code boli: Brak Spójności, Silne Sprzężenia i Brak Skalowalności SQL pod obciążeniem oraz niemożność otestowania logiki automatyzacją. 

Czas przejść do drugiego etapu kursu i wdrożyć fundamentalny, ale spektakularny szkielet Domain Driven Design w celu uratowania i zakapsułkowania reguł biznesu, z pominięciem całej technologicznej szmery, która otacza nasz projekt. Przejdź do: -> **[Moduł 2: Domain-Driven Design i Ochrona Niezmienników (Tactical DDD)](02_tactical_ddd.md)**.
