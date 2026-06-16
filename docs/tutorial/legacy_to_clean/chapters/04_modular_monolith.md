# Moduł 4: Modularny Monolit i Event-Driven Architecture

Gdy przepiszemy nasz stary, wzdęty kod do Czystej Architektury z podziałem DDD (Module 2) oraz Hexagonalnym odcięciem baz danych (Module 3), system zadziała perfekcyjnie w warunkach laboratoryjnych jednego "Zadania".

Ale w prawdziwym systemie e-commerce obsługa zamówień to dopiero wierzchołek góry. Musisz wysłać maila, wygenerować fakturę z księgowości i pomniejszyć stany magazynowe!

W SpagettiCode robiliśmy to po chamsku linijka pod linijką, dzwoniąc statycznie lub za sprawą globalnego wstrzykiwania do dziesiątek innych serwisów systemowych:
```php
// SpagettiCode 
$db->query("INSERT order ...");
InvoiceService::generate(...);
MailService::send(...);
Warehouse::decreaseStock(...);
```

Co, w przypadku gdy funkcja e-mail rzuci potężny warty miliony dolarów błąd w bibliotece PHPMailer? System upadnie. Transakcja "zamówieniowa" (Order) zawiesi się w locie i przerwie, magazyny zwrócą się jako zablokowane. To absurd, bo **Zamówienie** samo w sobie _zostało opłacone poprawnie_, mimo że mail promocyjny zawiódł.

## 4.1 Granice Kontekstu (Bounded Contexts)
Modularny Monolit to pożegnanie z ideą "systemu robiącego wszystko". Przez Bounded Context dzielimy fizycznie aplikację na Moduły (Foldery w nazwach biznesowych), które są niemal autonomicznymi księstwami:

* `src/Modules/Orders` (Świat odpowiedzialny TYLKO za zamówienia)
* `src/Modules/Notifications` (Inna bajka, odpowiedzialna TYLKO za logikę powiadomień SMS / Email)
* `src/Modules/Warehouse` (...)
* `src/Modules/Invoices` (...)

Żaden moduł w Modularnym Monolicie (MM) **NIE POWINIEN MIEĆ PRAWA KORZYSTAĆ Z KLASY APLIKACYJNEJ ANI ENTITY INNEGO MODUŁU!** Wywołanie z modułu `Orders` nowej instancji klasy `\App\Notifications\Domain\Mailer(...)` zrywa wszystkie zasady tego wzorca i wprowadza High Coupling, zamieniając tożsamość MM z powrotem w Monolit.

Jak księstwa mają współpracować, skoro nie mogą podać sobie bezpośrednio rąk? Rzucają dymne sygnały (Eventy).

## 4.2 Zdarzenia Domenowe (Domain Events) nadchodzą z odsieczą
Moduł Zamówień po prostu po wykonaniu logicznego przepływu oznajmia światu fakt historyczny: "**Wydarzyło się X**". Nie obchodzi go, kto to usłyszy. On wykrzykuje to do eteru przy pomocy potężnej wtyczki MessageBus (często wspieranej przez biblioteki takie jak Symfony Messenger).

```php
// Wewnątrz Modułu Zamówień \Orders\Application\UseCase\ImportOrdersUseCase.php
$order = new Order('BAS-213', 'allegro', ...);
$this->repository->add($order);

// Moduł wystrzeliwuje FLARĘ (Event)...
// Nie musisz wołać Maifera!
$this->eventBus->dispatch(new OrderImportedEvent($order->id, $order->externalId)); 
```
_Wewnątrz `OrderImportedEvent` wysyłasz tylko ID / Stringi (najlepiej prymitywy transferowe), a NIGDY obiekt tak głęboki jak `$order`, ponieważ słuchacze w INNYCH modułach naruszyliby zasadę dostępu z innych Bounded Contextów._

## 4.3 Słuchacze Wydarzeń (Event Handlers)
W innym końcu systemu - w odległej galaktyce Bounded Contextu `Notifications`, czeka nasłuchujący strażnik **EventHandler**. Kiedy serwera MessageBus odbiera wiadomość (Flarę) od `Orders`, budzi wszystkie zasubskrybowane słuchawki.

```php
namespace App\ModularMonolith\Notifications\Application\EventHandler;

use App\ModularMonolith\SharedKernel\Events\OrderImportedEvent;

class SendWelcomeEmailOnOrderImportedHandler 
{
    // Ten Księże wstrzykuje i operuje wyłącznie na narzędziach wysyłających.
    public function __construct(private EmailSenderInterface $mailer) {}

    public function __invoke(OrderImportedEvent $event): void
    {
        // On wykonuje asynchroniczną i potężną pracę bez wstrzymywania Serwisu Zamówień!
        $this->mailer->sendOrderConfirmation(
            to: $event->customerEmail, 
            id: $event->orderId // ID dostarczone we flarze z pierwszego modułu
        );
    }
}
```

### Korzyści Asynchronicznej Komunikacji (Event-Driven)

1.  **Odporność na Skalę:** Nawet gdy system w weekend obsłużył 1500 zamówień, to moduł maili po prostu odłoży sobie w tle 1500 Eventów i wyśle je spokojnie w swoim tempie po 50 na minutę. Zamówienie wykonało się w _4 milisekundy_, zamiast czekać za każdym razem w nieskończoność na serwery SMTP w obcym Bounded Contexcie.
2.  **Odporność na błędy (Resiliency):** Jeśli Serwer Poczty zawiedzie. Event zostaje przełożony w kolejce tzw. Failed Retry Message Buss. Powtórzy się automatycznie za 30 sekund. Twój serwer Zamówień ani klient wpisujący numer karty _NIE zauważyli opóźnienia Poczty_!.
3.  **Łatwość wprowadzania wymogów (Otwarcie Zamknięcie)** Gdy Biznes w 2029 r. poprosi: „Po każdym nowym opłacanym Zamówieniu daj punkty do modułu Lojalnościowego (Loyalty)”, co robisz?  
    Absolutnie ZEROWO ingerujesz w serce aplikacji (Moduł Orders)! Po prostu tworzysz klasę `AddPointsOnOrderImportedHandler` w nowym Module `Loyalty`. Ten System został tak genialnie zaprojektowany, że rozwijałbyś go przez 10 lat z zerowym ryzykiem regresji na głównej autostradzie transakcyjnej!

Mając w garści te gigantyczne koncepcje, jesteś gotowy zmierzyć się z legendarnym przejściem systemu w prawdziwy wielki "Big Tech" świata Cloud Native:
Gotów? Idziemy dalej: -> **[Moduł 5: Od Modularnego Monolitu Płynnie w Mikroserwisy i Feature Flags](05_feature_flags_mikroserwisy.md)**
