# System rezerwacji usług - dokumentacja

- **Autorzy:** Kyrylo Shynkarenko, Sandro Radomski
- **Wersja online:** https://rezerwacja.srv2137382.hstgr.cloud
- **phpMyAdmin:** https://pma.srv2137382.hstgr.cloud
- **Repozytorium:** https://github.com/KirilShy/rezerwacja-uslug

## Spis treści

1. [Opis systemu](#1-opis-systemu)
2. [Wymagania](#2-wymagania)
3. [Technologie](#3-technologie)
4. [Instalacja i uruchomienie](#4-instalacja-i-uruchomienie)
5. [Architektura aplikacji](#5-architektura-aplikacji)
6. [Baza danych](#6-baza-danych)
7. [Logika rezerwacji](#7-logika-rezerwacji)
8. [Bezpieczeństwo](#8-bezpieczeństwo)
9. [Instrukcja użytkownika](#9-instrukcja-użytkownika)
10. [Testy](#10-testy)
11. [Wdrożenie na serwer](#11-wdrożenie-na-serwer)

---

## 1. Opis systemu

Aplikacja internetowa do rezerwacji wizyt w serwisie komputerowym. Klient przegląda ofertę, wybiera usługę, pracownika, dzień w kalendarzu i wolną godzinę, a następnie potwierdza rezerwację. Pracownik obsługuje swoje wizyty i zmienia ich statusy. Administrator zarządza ofertą, pracownikami, ich godzinami pracy i urlopami, klientami oraz wszystkimi rezerwacjami.

System pilnuje, żeby u jednego pracownika nie powstały dwie nakładające się wizyty: sprawdza to aplikacja przy wyświetlaniu wolnych godzin, ponownie tuż przed zapisem i dodatkowo baza danych (wyzwalacz).

## 2. Wymagania

### Wymagania funkcjonalne

| Rola | Funkcje |
|---|---|
| Gość | przegląda ofertę, filtruje usługi według kategorii i dostępności, sprawdza wolne terminy w kalendarzu, zakłada konto |
| Klient | loguje się, odzyskuje dostęp po zapomnieniu hasła, rezerwuje wizytę (usługa → pracownik → data → godzina → potwierdzenie), widzi historię swoich rezerwacji, anuluje przyszłą rezerwację, edytuje swoje dane i zmienia hasło, dostaje potwierdzenia mailem |
| Pracownik | widzi wizyty na dziś, przyszłe i historię, otwiera szczegóły wizyty z danymi klienta, zmienia status wizyty |
| Administrator | dashboard ze statystykami, zarządzanie kategoriami, usługami, pracownikami (usługi, godziny pracy, urlopy), klientami (edycja, blokowanie, reset hasła), rezerwacjami (filtry, zmiana statusu, eksport CSV), kalendarz rezerwacji |

Klient nie może zarezerwować wizyty bez konta. Statusy rezerwacji: oczekująca, potwierdzona, zrealizowana, anulowana.

### Wymagania niefunkcjonalne

- hasła przechowywane jako skrót (`password_hash`),
- każda strona i operacja sprawdza rolę i właściciela danych po stronie serwera,
- interfejs działa na komputerze i telefonie,
- błędy techniczne nie są pokazywane użytkownikowi (trafiają do logu serwera).

## 3. Technologie

| Warstwa | Technologia |
|---|---|
| Serwer | PHP 8 (czysty PHP, PDO) |
| Baza danych | MySQL 8 / MariaDB (widoki, funkcje, wyzwalacze, transakcje) |
| Interfejs | HTML5, CSS3 (bez frameworka, układ responsywny), JavaScript (AJAX przez `fetch`) |
| Poczta | PHPMailer (SMTP) |
| Kontrola wersji | Git, GitHub |

## 4. Instalacja i uruchomienie

Wymagania: PHP 8.0+ z rozszerzeniem `pdo_mysql`, MySQL 8 lub MariaDB 10.5+.

1. Pobierz repozytorium:
   ```
   git clone https://github.com/KirilShy/rezerwacja-uslug.git
   cd rezerwacja-uslug
   ```
2. Utwórz bazę z tabelami, widokami, funkcjami, wyzwalaczami i danymi testowymi:
   ```
   mysql -u root < database/database.sql
   ```
   Skrypt usuwa i tworzy bazę `rezerwacja_uslug` od nowa. Daty rezerwacji testowych liczą się od dnia importu.
3. Jeśli łączysz się z bazą innymi danymi niż `root` bez hasła na `localhost`, skopiuj `config/config.local.example.php` jako `config/config.local.php` i uzupełnij stałe `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`. Plik `config.local.php` jest w `.gitignore`, więc hasła nie trafiają do repozytorium.
4. Uruchom serwer w katalogu projektu i otwórz `http://localhost:8000`:
   ```
   php -S localhost:8000
   ```
5. Poczta (opcjonalnie): w `config.local.php` ustaw `SMTP_HOST`, `SMTP_PORT`, `SMTP_UZYTKOWNIK`, `SMTP_HASLO`, `MAIL_NADAWCA` i `ADRES_STRONY`. Bez tych ustawień maile (np. link resetu hasła) zapisują się do pliku `logs/poczta.log`.

### Konta testowe

Hasło dla wszystkich kont: `haslo123`

| Rola | Email |
|---|---|
| Administrator | admin@serwis.pl |
| Pracownik | jan.nowak@serwis.pl, piotr.zielinski@serwis.pl |
| Klient | ewa@klient.pl, tomasz@klient.pl |

## 5. Architektura aplikacji

### Struktura katalogów

```
config/      połączenie z bazą (database.php) i lokalne dane dostępowe (config.local.php)
css/         style.css - wygląd całej aplikacji
database/    database.sql (skrypt bazy) i erd.md (diagram ERD)
docs/        dokumentacja
includes/    kod wspólny dla wielu stron (nie jest dostępny bezpośrednio z przeglądarki)
js/          script.js - potwierdzanie operacji i pobieranie wolnych godzin (AJAX)
public/      strony aplikacji
tests/       testy automatyczne
index.php    przekierowanie do public/index.php
```

### Przepływ żądania

Każda strona w `public/` działa według tego samego schematu:

1. dołącza `includes/wspolne.php`, który łączy się z bazą (`config/database.php`), uruchamia sesję (`includes/auth.php`) i ładuje ochronę CSRF (`includes/csrf.php`),
2. wywołuje `chronStrone('rola')`: sprawdza, czy użytkownik jest zalogowany, czy konto jest aktywne i czy ma właściwą rolę (inaczej przekierowanie do logowania albo błąd 403); przy wysłaniu formularza sprawdza też token CSRF,
3. obsługuje formularz (walidacja po stronie serwera, zapytania z parametrami), zapisuje komunikat i przekierowuje (wzorzec Post/Redirect/Get),
4. pobiera dane do wyświetlenia, najczęściej z widoków bazy,
5. wyświetla stronę przez `naglowekStrony()` i `stopkaStrony()`, a każdy tekst z bazy przechodzi przez `e()` (ochrona przed XSS).

### Najważniejsze pliki wspólne

| Plik | Zawartość |
|---|---|
| `includes/auth.php` | sesja, logowanie, sprawdzanie roli, zmienna `@zmienil_id` dla wyzwalaczy |
| `includes/wspolne.php` | szablon strony, menu zależne od roli, komunikaty, funkcje pomocnicze |
| `includes/admin.php` | wspólny początek stron panelu administratora (tylko rola administrator) |
| `includes/terminy.php` | godziny pracy, urlopy, wyliczanie wolnych godzin, sprawdzanie terminu |
| `includes/statusy.php` | zmiana statusu rezerwacji w transakcji, historia statusów |
| `includes/kalendarz.php` | siatka kalendarza miesiąca (rezerwacja klienta i kalendarz admina) |
| `includes/poczta.php` | wysyłanie maili przez SMTP |

## 6. Baza danych

Diagram ERD: `database/erd.md`. Skrypt: `database/database.sql`.

| Tabela | Zawartość |
|---|---|
| `uzytkownicy` | konta: imię, nazwisko, email (UNIQUE), skrót hasła, telefon, rola, aktywność |
| `kategorie_uslug` | kategorie oferty |
| `uslugi` | usługi: kategoria, cena, czas trwania, aktywność |
| `pracownicy` | pracownicy powiązani z kontem użytkownika (1:1) |
| `pracownicy_uslugi` | które usługi wykonuje pracownik (relacja N:M) |
| `dostepnosc_pracownikow` | godziny pracy w poszczególne dni tygodnia |
| `dni_wolne` | urlopy i dni wolne pracowników |
| `rezerwacje` | wizyty: klient, pracownik, usługa, data, godziny, status, komentarz |
| `historia_statusow` | każda zmiana statusu rezerwacji (zapisywana przez wyzwalacze) |
| `proby_logowania` | nieudane logowania (limit 5 prób na 15 minut) |
| `resety_hasla` | skróty tokenów resetu hasła z datą ważności |

Integralność danych zapewniają klucze obce (`ON DELETE RESTRICT` tam, gdzie usunięcie zniszczyłoby historię, `CASCADE` dla danych zależnych), ograniczenia `CHECK` (np. koniec wizyty po początku, cena nieujemna) oraz indeksy pod najczęstsze zapytania.

### Widoki, funkcje i wyzwalacze

| Obiekt | Rodzaj | Zastosowanie |
|---|---|---|
| `v_rezerwacje` | widok | rezerwacje z danymi klienta, pracownika i usługi - listy we wszystkich panelach, eksport CSV, maile |
| `v_statystyki_uslug` | widok | liczba rezerwacji i przychód każdej usługi - dashboard i lista usług |
| `v_oferta` | widok | aktywne usługi z liczbą pracowników - oferta i filtr dostępności |
| `f_koliduje` | funkcja | liczba wizyt nachodzących na podany przedział godzin |
| `f_przychod` | funkcja | przychód ze zrealizowanych wizyt w okresie - dashboard |
| `trg_rezerwacje_kolizja_dodanie`, `trg_rezerwacje_kolizja_zmiana` | wyzwalacze | blokują zapis nakładającej się wizyty |
| `trg_rezerwacje_historia_dodanie`, `trg_rezerwacje_historia_zmiana` | wyzwalacze | zapisują historię statusów |
| `trg_uzytkownicy_email_dodanie`, `trg_uzytkownicy_email_zmiana` | wyzwalacze | zapisują email małymi literami |

Szczegółowy opis, gdzie każdy obiekt jest używany, oraz lista transakcji: `docs/widoki_wyzwalacze_funkcje.txt`.

## 7. Logika rezerwacji

1. **Wolne godziny** (`wolneTerminy()` w `includes/terminy.php`): dla wybranego dnia pobierane są godziny pracy pracownika w tym dniu tygodnia; urlop oznacza brak godzin. Od początku pracy co 15 minut sprawdzane jest, czy usługa zmieści się przed końcem pracy, czy godzina nie minęła i czy nie koliduje z aktywną rezerwacją.
2. **Reguła kolizji**: nowa wizyta koliduje z istniejącą, gdy zaczyna się przed jej końcem i kończy po jej początku. Przy wizycie 10:00-11:00 zablokowane są 9:30-10:30, 10:00-11:00, 10:15-10:45, 10:30-11:30 i 9:30-11:30, a dozwolone 9:00-10:00 i 11:00-12:00.
3. **Zapis** (`public/zapisz_rezerwacje.php`): w transakcji blokowany jest wiersz pracownika (`SELECT ... FOR UPDATE`), termin jest sprawdzany od nowa (przeszłość, pracownik wykonuje usługę, urlop, godziny pracy, kolizje), a dopiero potem zapisywany. Równoczesne próby zajęcia tego samego terminu wykonują się po kolei, więc przechodzi tylko jedna. Wyzwalacz w bazie jest dodatkowym zabezpieczeniem.
4. **Statusy**: nowa rezerwacja jest oczekująca; pracownik lub administrator zmienia status, klient może anulować swoją przyszłą rezerwację. Każda zmiana trafia do historii.

## 8. Bezpieczeństwo

- hasła: `password_hash()` / `password_verify()`; reset hasła przez administratora (losowe hasło tymczasowe pokazane raz) albo, przy skonfigurowanym SMTP, przez jednorazowy link ważny 1 godzinę (w bazie tylko skrót SHA-256 tokenu),
- SQL: wyłącznie zapytania z parametrami (PDO, `ATTR_EMULATE_PREPARES = false`),
- XSS: każdy tekst wyświetlany w HTML przechodzi przez `htmlspecialchars` (funkcja `e()`),
- CSRF: ukryty token w każdym formularzu, sprawdzany na serwerze,
- sesja: ciasteczko `HttpOnly` i `SameSite`, nowe id sesji po zalogowaniu, wylogowanie zablokowanego konta,
- uprawnienia: rola sprawdzana przy każdej stronie; klient i pracownik widzą tylko swoje rezerwacje (warunek z id z sesji, nie z adresu),
- logowanie: blokada po 5 nieudanych próbach na 15 minut,
- błędy: użytkownik widzi tylko ogólny komunikat, szczegóły trafiają do logu,
- konfiguracja: hasła do bazy i SMTP tylko w `config.local.php`, poza repozytorium; katalogi `config/`, `database/`, `includes/` i `tests/` są zablokowane dla przeglądarki (`.htaccess`).

## 9. Instrukcja użytkownika

### Klient

1. **Rejestracja**: „Zarejestruj się” w menu, podaj imię, nazwisko, email, telefon i hasło. Po rejestracji przyjdzie mail z potwierdzeniem.
2. **Rezerwacja**: na stronie głównej wybierz usługę (możesz filtrować po kategorii i dniu z wolnym terminem), kliknij „Zarezerwuj termin”, wybierz pracownika, kliknij dzień w kalendarzu (zielone dni mają wolne godziny), wybierz godzinę, opcjonalnie dodaj komentarz i potwierdź. Przyjdzie mail z podsumowaniem.
3. **Moje rezerwacje**: lista przyszłych oraz zakończonych i anulowanych wizyt z usługą, pracownikiem, datą, godziną, ceną i statusem. Przyszłą wizytę można anulować.
4. **Moje konto**: edycja imienia, nazwiska i telefonu, zmiana hasła.
5. **Zapomniane hasło**: administrator ustawia w panelu hasło tymczasowe, które klient zmienia po zalogowaniu w „Moje konto” → „Zmień hasło”. Jeśli serwer ma skonfigurowaną pocztę (SMTP), klient może też sam wysłać sobie link resetu przez „Nie pamiętasz hasła?” na stronie logowania.

### Pracownik

1. Po zalogowaniu widzi „Moje wizyty”: na dziś, przyszłe i historię.
2. „Szczegóły” pokazuje dane klienta, usługę, komentarz i historię statusów.
3. Status zmienia się w szczegółach wizyty (np. oczekująca → potwierdzona → zrealizowana). Klient dostaje maila przy potwierdzeniu lub anulowaniu.

### Administrator

| Zakładka | Co można zrobić |
|---|---|
| Dashboard | liczba klientów, pracowników, usług, rezerwacji; wizyty na dziś; przychód; wykresy |
| Kategorie | dodawanie, edycja, usuwanie (tylko kategorii bez usług) |
| Usługi | dodawanie, edycja, aktywacja/dezaktywacja, usuwanie usług bez rezerwacji |
| Pracownicy | dodawanie, dane, aktywność, przypisane usługi, godziny pracy, dni wolne |
| Użytkownicy | wyszukiwanie, edycja danych, reset hasła (hasło tymczasowe), blokowanie i odblokowanie kont |
| Rezerwacje | filtrowanie po dacie, statusie, pracowniku i kliencie, szczegóły, zmiana statusu, eksport CSV |
| Kalendarz | miesiąc z liczbą wizyt i urlopami; kliknięcie dnia pokazuje jego wizyty |

## 10. Testy

```
php tests/testy.php
```

Testy sprawdzają regułę kolizji (wszystkie przykłady z wymagań), wyliczanie wolnych godzin, godziny pracy, urlopy, rezerwacje w przeszłości, funkcję `f_koliduje`, wyzwalacze (blokada kolizji, historia statusów, email) i widoki. Działają w transakcji wycofywanej na końcu, więc nie zmieniają danych.

## 11. Wdrożenie na serwer

Aplikacja działa na serwerze VPS (Ubuntu) w kontenerach Docker opisanych w `deploy/docker-compose.yml`:

| Kontener | Zadanie |
|---|---|
| `app` | PHP 8.4 + Apache (`deploy/Dockerfile`), katalog strony to repozytorium |
| `db` | MySQL 8.4; dostępna tylko wewnątrz sieci Dockera, nie z internetu |
| `phpmyadmin` | phpMyAdmin pod adresem https://pma.srv2137382.hstgr.cloud |

HTTPS (certyfikaty Let's Encrypt) zapewnia serwer pośredniczący Traefik działający na tym samym VPS.

Kroki wdrożenia:

1. `git clone` repozytorium na serwer, utworzenie pliku `.env` z hasłem roota bazy (poza katalogiem strony) i `config/config.local.php` z danymi bazy i adresem strony.
2. `docker compose --env-file .env up -d --build` w katalogu `deploy/`.
3. Import `database/database.sql` jako root bazy i utworzenie użytkowników: `rezerwacja` dla aplikacji (tylko SELECT, INSERT, UPDATE, DELETE, EXECUTE) oraz osobnego konta do przeglądania bazy w phpMyAdmin.
4. Aktualizacja: `git pull` na serwerze (kod jest podmontowany do kontenera).

Baza musi pozwalać na tworzenie widoków, funkcji i wyzwalaczy; w MySQL z włączonym logiem binarnym kontener bazy działa z opcją `--log-bin-trust-function-creators=1`.
