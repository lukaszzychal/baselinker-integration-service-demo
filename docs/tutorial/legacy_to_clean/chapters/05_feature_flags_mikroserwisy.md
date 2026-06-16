# Rozdział 4: Skalowanie, Feature Flags i Wstęp do Mikroserwisów

Ten rozdział omawia problem skalowalności monolitu, jak go bezpiecznie rozwijać poprzez przełączniki funkcjonalności (Feature Flags) oraz dylemat przejścia na Mikroserwisy. Odpowiemy tutaj na kluczowe pytanie z analiz: "Jak użyć tego w Modularnym Monolicie?".

## Część 1: Piekło podmiany API a Wzorzec Feature Flags

Kiedy tworzysz nowy system płatności lub nową integrację (np. zmieniasz V1 bazowego API Baselinkera na testowane, nowoczesne V2 API REST API), nie wgrywasz tego "na twardo" i nie nadpisujesz kodu, ponieważ:
- Ewentualny błąd zablokuje produkcję.
- Wypchnięcie nowej wersji wymaga wyłączenia systemu.
- Wycofanie (rollback) do starej wersji (gdy coś pójdzie nie tak z V2) wymaga ponownego deployowania starego brancha.

**Odpowiedzią jest system Feature Flag (Przełączników Funkcjonalności).**

### Czym jest Feature Flag (Przełącznik)?
To koncepcja owijania logiki biznesowej wokół instrukcji warunkowej, zarządzanej **zdalnie z zewnętrznego panelu konfiguracji** albo serwisu (np. narzędzia LaunchDarkly, Unleash Server czy nawet prostej rozbudowanej tabeli w bazie danych zarządzanej panelem Admina lub zmiennych środowiskowych `.env`). 

Służy on do płynnego i stopniowego modyfikowania działania środowiska Live. Cechą absolutnie kluczową w Modularnym Monolicie jest wprowadzanie tych flag pod warstwą Abstrakcji, ukrywając złożoność przed samą Logiką i Modelami (Domeną).

### Feature Flags w Czystej Architekturze w Modularnym Monolicie

Załóżmy przypadek z zadania: masz `BaselinkerOrderProvider` (Adapter V1, np. odpytujący SOAP czy stary REST), ale biznesowo wybudowałeś nowiutki Adapter V2: `BaselinkerV2RestOrderProvider`. 
Którego użyć? Skąd UseCase ma widzieć?

**BŁĘDNE PODEJŚCIE:** Mieszanie Ifów w Domenie / UseCase.
```php
class ImportOrdersUseCase {
   // Złe! To gwałci SRP, ten UseCase nagle zarządza konfiguracją środowiska!
   public function execute() {
       if (getenv('FEATURE_NEW_BASELINKER')) {
           $provider = new BaselinkerV2RestOrderProvider();
       } else {
           $provider = new BaselinkerOrderProvider();
       }
   }
}
```

**PRAWIDŁOWE PODEJŚCIE W MODULARNYM MONOLICIE:** 
Proxy / Factory pod warstwą Aplikacyjną. Tworzysz nową klasę implementującą ten sam interfejs (np. `FeatureToggledOrderProvider`), która pod spodem podejmuje decyzję. Logika (UseCase) nie ma pojęcia, że cokolwiek znajduje się pod maską. Twój Modularny Monolit w katalogu `SharedKernel` trzyma uniwersalną obsługę Flagi obok Infrastruktury. Interfejs do decydowania, czy coś włączyć podaje odpowiednie Feature.

Wejdź w tym momencie do repozytorium do katalogu `src/SharedKernel/FeatureFlags` aby zobaczyć implementację tego wzorca dla naszego UseCase:
`src/ModularMonolith/Orders/Infrastructure/FeatureToggledOrderProvider.php`. To ukazuje w pełni odpowiedź na pytanie, jak tego użyć – bez naruszenia izolacji warstw DDD i w elastyczny sposób!

---

## Część 2: Skalowanie za pomocą Message Brokera
Gdy Feature Flaga zadziała, a V2 podniesie liczbę obsługiwanych zamówień, pojęcie asynchoniczności nabierze w Monolicie priorytetu nr 1.
Jeżeli zauważysz, że obciążenie rośnie - modularny monolit wciąż działa w paradygmacie języka np. PHP na jednym kontenerze PHP-FPM, w bloku żądanie-odpowiedź (Req-Res).
Aby zapobiec problemom, `EventBus` w Use Case zamiast szukać odbiorcy synchronicznie w aplikacji z modułu `Notification`, nadaje on ten Event na kolejkę zewnętrzną (RabbitMQ/Kafka). Aplikacja się odłącza i zwraca 200 OK użytkownikowi internetu w milisekundy. Koniec cyklu. Osobny kontener w tle wywołuje Handlery do przetwarzania tych opóźnionych zdarzeń w sposób rozproszony na farmę kontenerów konsumentów.

## Część 3: Wyrwanie do Mikroserwisów
Moduł `Orders` zarabia najwięcej na CPU baz danych, a Moduł `Notifications` stawia największe obciążenie pamięci (generuje i śle maile).  Jeżeli wysłanie 10.000 wiadomości obciąży maszynę, wpłynie to na zwolnienie procesowania `Orders`. Wtedy rodzi się *Mikroserwis*. Z pomocą platform konteneryzacji i DevOps całkowicie fizycznie odrywamy cały kod `Notifications` (nie naruszając go specjalnie, poza portem komunikacji przez Kafkę) do osobnego gita, i rzucamy na oddzielny serwer u dostawcy w chmurze z osobną, izolowaną bazą danych odgórnie dedykowaną powiadomieniom.  Modularny Monolit to doskonała, naturalna faza ewolucyjna (inkubator) przed ostatecznym rozpadem na oddzielne środowiska oprogramowania.
