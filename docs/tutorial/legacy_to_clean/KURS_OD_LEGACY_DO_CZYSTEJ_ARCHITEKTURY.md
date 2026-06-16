# Kompleksowy Kurs: Od Legacy do Czystej Architektury (Wydanie Rozszerzone)

Witaj w pełnowymiarowym kursie architektury oprogramowania. Materiał ten jest przeznaczony dla programistów, którzy opanowali już składnię języka i podstawy programowania obiektowego, a teraz stają przed problemem tworzenia dużych, złożonych systemów oprogramowania (tzw. aplikacji Enterprise).

Nie znajdziesz tutaj powierzchownych streszczeń. Każdy moduł to głęboka analiza teoretyczna poparta konkretnymi wdrożeniami na poziomie kodu, metrykami jakości i rzeczywistymi problemami produkcyjnymi (jak np. zapytania "N+1"). Jako głównej kanwy użyjemy projektu z obszaru e-commerce – importu zamówień (analogicznego do zadań rekrutacyjnych typu Senior/Architect).

## 📖 Czego nauczysz się z tego kursu?
Przejdziemy przez kompletną ewolucję systemu, udowadniając dlaczego dany wzorzec był potrzebny, a nie tylko jak go zaimplementować.

1. Zrozumiesz, jak zmierzyć dług technologiczny i dlaczego Twój kod staje się "Kulą Błota".
2. Nauczysz się analizować "Spójność" (Cohesion) i "Sprzężenie" (Coupling).
3. Poznasz taktyczne wzorce Domain-Driven Design (DDD) – w tym m.in. Value Objects, Encje, Niezmienniki (Invariants).
4. Opanujesz Architekturę Heksagonalną (Porty i Adaptery) i zasadę Odwrócenia Zależności chroniącą serce biznesowe aplikacji.
5. Zamienisz chaotyczny kod na ułożony Modularny Monolit komunikujący się przez Wydarzenia (Domain Events i Event Bus).
6. Dowiesz się jak wdrażać na produkcję niezależne zmiany przez Feature Flags oraz kiedy i w jaki sposób rozbić system na Mikroserwisy.

---

## 📚 Spis Treści (Przejdź do poszczególnych modułów kursu)

Oto dedykowane, obszerne rozdziały. Rekomendujemy realizowanie ich w kolejności od 1 do 5.

* **[Moduł 1: Anatomia Big Ball of Mud & Piekło Zależności](chapters/01_big_ball_of_mud.md)**
  *Analiza antywzorców, metryk długu technicznego, problemu SRP i wpływu na produkcję (performance i N+1). Zawiera dokładną sekcję debugowania błędu `SpagettiOrderProcessor`.*

* **[Moduł 2: Domain-Driven Design i Ochrona Niezmienników (Tactical DDD)](chapters/02_tactical_ddd.md)**
  *Architektura to biznes. Omawiamy Anemiczną Domenę, ratunek płynący z Value Object'ów i budowę potężnych, chronionych Encji.*

* **[Moduł 3: Clean Architecture / Hexagonal - Porty i Adaptery w Praktyce](chapters/03_hexagonal_architecture.md)**
  *Odwracanie zależności. Jak nakreślić granicę między Logiką (Use Cases) a Infrastrukturą (Baza danych, Zewnętrzne API). Wzorzec Dependency Injection bez tajemnic.*

* **[Moduł 4: Modularny Monolit (Modular Monolith) i Komunikacja (Event Driven)](chapters/04_modular_monolith.md)**
  *Dzielenie systemu na Bounded Contexts. Wprowadzenie magistrali zdarzeń (Event Bus), które ratuje przed obciążeniem asynchronicznym.*

* **[Moduł 5: Skalowanie, Feature Flags i Decyzja o Mikroserwisach](chapters/05_feature_flags_mikroserwisy.md)**
  *Wzorzec Decorator (Proxy) ukrywający Feature Flagi przed Logiką Biznesową, oraz techniki wdrażania zmian ułamkowi użytkowników. Teoretyczno-praktyczne zestawienie Monolitu Modułowego z Architekturą Mikroserwisową.*

---

## 💻 Środowisko Kodowe (Repozytorium do Zadań)

Integralną częścią kursu jest kod źródłowy umieszczony w katalogu `src/`. Możesz go traktować jak poligon doświadczalny.
Struktura ewoluuje od złego po idealne rozwiązanie:

1. `src/LegacyApp/` – punkt wyjściowy, tzw. Kula Błota. Przeanalizuj plik `SpagettiOrderProcessor.php`.
2. `src/ModularMonolith/` – docelowy stan po refaktoryzacji, łączący DDD, Architekturę Heksagonalną oraz Modularny Monolit komunikujący się przez architekturę zorientowaną na zdarzenia (EDA).
3. `src/SharedKernel/` – współdzielony blok klocków używanych między modułami, takimi jak serwisy obsługujące system skalowania Flagami Funkcjonalności.

Zaczynajmy! Wybierz Moduł 1 ze spisu treści i otwórz go w swoim IDE.
