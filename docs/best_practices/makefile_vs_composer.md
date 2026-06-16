# Podział skryptów: Makefile vs composer.json

W nowoczesnych projektach (szczególnie tych wykorzystujących konteneryzację, np. Docker), automatyzacja codziennej pracy dewelopera i procesów CI/CD jest kluczowa. Bardzo popularną i rekomendowaną praktyką jest rozdzielenie odpowiedzialności (ang. *Separation of Concerns*) na poziomie skryptów operacyjnych pomiędzy dwa narzędzia: **Makefile** oraz **composer.json**.

Ten dokument wyjaśnia, dlaczego taki podział jest stosowany, jakie niesie korzyści i jak poprawnie go implementować.

---

## 1. Rola `composer.json` (Kontekst Aplikacji / PHP)

Sekcja `"scripts"` w pliku `composer.json` służy do zarządzania narzędziami ściśle związanymi z **językiem PHP i samą aplikacją**. Jest to miejsce, w którym definiujemy wywołania m.in. narzędzi weryfikacji kodu, testów czy analizy statycznej.

Narzędzie wywołujące te skrypty zakłada, że w środowisku, w którym zostało uruchomione, **znajduje się interpreter PHP**. 

### Co powinno się tu znaleźć?
- Uruchamianie testów (PHPUnit, Pest)
- Analiza statyczna (PHPStan, Psalm)
- Lintery i formattery (PHP-CS-Fixer, ECS)
- Skrypty cyklu życia Composera (np. czyszczenie cache, instalacja asetów Symfony)

### Przykład definicji (z projektu):
```json
"scripts": {
    "test": "vendor/bin/phpunit",
    "test:contract": "vendor/bin/phpunit --group external",
    "analyse": "vendor/bin/phpstan analyse",
    "cs:fix": "vendor/bin/php-cs-fixer fix",
    "cs:check": "vendor/bin/php-cs-fixer fix --dry-run --diff"
}
```

### Wywołanie w czystym środowisku:
```bash
composer analyse
composer test
```

---

## 2. Rola `Makefile` (Kontekst Infrastruktury / Dockera)

Z punktu widzenia programisty (Host OS - np. system macOS, Linux, Windows), uruchomienie kodu zapisanego wyżej zazwyczaj wymaga wykonania go w odpowiedniej **maszynie wirtualnej lub kontenerze Docker**.

Zadaniem `Makefile` jest ukrycie złożoności infrastruktury i orkiestracji (ang. *Orchestration*) przed deweloperem. `Makefile` to nasz główny "panel sterowania" powołujący całe środowisko do życia i zlecający kontenerom odpowiednie zadania.

### Co powinno się tu znaleźć?
- Komendy startujące i gaszące infrastrukturę (np. `docker compose up / down`)
- Podgląd logów 
- Wejście do kontenera (`bash` / `shell`)
- Skrypty wielofazowe (np. `test-setup`, który stawia kontenery, czeka na postawienie bazy, dokonuje instalacji i przeprowadza migracje)
- Skrypty pełniące rolę proxy (wrappera) wywołujące skrypty z `compser.json` wewnątrz kontenera aplikacji.

### Przykład definicji (z projektu):
```makefile
up:
	docker compose up -d

# Wrapper dla Composera, działający już WEWNĄTRZ kontenera
phpstan:
	docker compose exec app composer analyse

# Złożony proces inicjalizacyjny trudny do zapisania w samym composerze
test-setup:
	docker compose build app
	docker compose up -d
	@echo "Waiting for DB..."
	@for i in 1 2 3; do docker compose exec -T db pg_isready -U app -d baselinker_dev 2>/dev/null && break; sleep 1; done
	docker compose exec -T app composer install
	docker compose exec -T app php bin/console doctrine:migrations:migrate --no-interaction --env=test
```

---

## 3. Współpraca: Dlaczego ten podział jest tak genialny?

Wyobraź sobie, że nowy programista w zespole chce odpalić analizę statyczną. 

Gdyby nie było podziału i cała definicja znajdowałaby się tylko w `composer.json`, musiałbyś oczekiwać, że programista ma odpowiednią wersję PHP zainstalowaną lokalnie na swoim komputerze, aby odpalić `composer analyse`. Jeśli nie ma – wystąpi błąd.
Gdyby wpisać logikę dockera do `composer.json` (np. `"analyse": "docker compose exec app vendor/bin/phpstan analyse"`), skrypt testowy przestałby działać na serwerach CI/CD (np. GitHub Actions) gdzie kod często uruchamiany jest bezpośrednio w wirtualnej strukturze obrazu (bez zewnętrznego demona Dockera udostępnionego dla kontenera).

**Rozwiązanie:**
1. Nowy deweloper wpisuje po prostu `make phpstan` na swoim fizycznym komputerze.
2. `make` oddelegowuje zadanie do Dockera: `docker compose exec app ...`
3. Docker wchodzi do kontenera `app` (gdzie na pewno jest optymalne środowisko PHP 8.4) i wewnątrz niego odpala `composer analyse`.
4. `composer.json` rozwija alias do faktycznej komendy `vendor/bin/phpstan analyse` i zwraca wynik.

---

## 4. Zalety i Wady tego rozwiązania

### ✅ Zalety
* **Niski próg wejścia dla nowych (DX - Developer Experience)**: Nowy twórca nie musi znać długich poleceń Dockera, nie musi znać przełączników PHPUnit-a. Uruchamia `make test` i wszystko dzieje się samo.
* **Hermetyzacja CI/CD**: Narzędzia CI (np. GitLab CI, Github Actions) często same operują swoimi kontenerami i potrzebują uruchamiać tzw. "czyste programy". Mogą po prostu wywoływać `composer test` pomijając całkowicie zasady z `Makefile` wykorzystywane podczas dewelopmentu lokalnie.
* **Brak "Vendor Lock-in" na środowisku hosta**: Nie uzależniamy procesów PHP (composer) od posiadanego mechanizmu (Docker, Vagrant, lokalne PHP). Composer nie wie o Dockerze i nie musi!
* **Standaryzacja**: `Makefile` ma bardzo uniwersalną składnię i autouzupełnianie komend we współczesnych terminalach (często podpowiedzi klawiszem `TAB`).

### ❌ Wady
* **Dodatkowa warstwa abstrakcji**: Konieczność zarządzania dwoma plikami i synchronizacji nazewnictwa w razie potrzeb.
* **Ograniczenia platformy (Windows)**: Podstawowy wiersz poleceń `cmd` na systemie Windows nie wspiera dyrektywy `make` instalowanej natywnie. Trzeba korzystać z WSL (Windows Subsystem for Linux), Git Basha, Cygwina lub narzędzi zastępczych jak np. globalny pakiet PHP Task Runner.

---

## 5. Dobre Praktyki (Best Practices)

1. **Utrzymuj powiązanie nazw**: Jeśli posiadasz zdefiniowany alias w composerze pt. `cs:fix`, nazwij swój cel w pliku Makefile bardzo podobnie (np. `cs-fix`). 
2. **Zachowuj czystą odpowiedzialność**: W pliku Makefile _unikaj_ pętli logicznych i nadmiaru zmiennych (złożone skrypty deleguj np. do plików `*.sh` montowanych obok i do nich kieruj Make).
3. **Nie hardkoduj ścieżek `vendor/bin` w Makefile**: W `Makefile` zawsze odwołuj się do poleceń composera (`composer test`), a nie bezpośrendich binarek dockera w systemie (`docker compose exec app vendor/bin/phpunit`). Wtedy parametry przekazujesz w jednym punkcie u podstaw (plik `composer.json`).
4. **.PHONY**: W pliku Makefile używaj deklaracji `.PHONY`, tak jak zrobiono w projekcie `baselinker-integration-service-demo`. Zapobiega to konfliktom wywołań komend, jeśli w katalogu głównym pojawiłby się np. plik lub folder o nazwie `test` czy `up`.
5. **Opisowość z '@'**: Dołączaj flagi wyciszania `@` przez skryptami `echo`, aby nie rzucać za dużo niepotrzebnego tekstu deweloperowi podczas łańcuchowania potężnych paczek komend (tak jak zostało zrobione ze sleep connection retry w docelowym repozytorium).
