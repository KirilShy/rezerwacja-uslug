# System rezerwacji usług - serwis komputerowy

Aplikacja do rezerwacji wizyt w serwisie komputerowym. Klient wybiera usługę, pracownika, datę i wolną godzinę, a pracownik i administrator obsługują rezerwacje w swoich panelach.

Wersja online: https://rezerwacja.srv2137382.hstgr.cloud
phpMyAdmin: https://pma.srv2137382.hstgr.cloud

**Autorzy:** Kyrylo Shynkarenko, Sandro Radomski

**Technologie:** PHP 8.4 (PDO), MySQL 8.4, HTML5, CSS3, JavaScript

## Uruchomienie

```
mysql -u root < database/database.sql
php -S localhost:8000
```

Potem otwórz `http://localhost:8000`. Inne dane do bazy niż `root` bez hasła wpisz w `config/config.local.php` (wzór: `config/config.local.example.php`). Testy: `php tests/testy.php`.

## Konta testowe

Hasło: `haslo123`

- Administrator: `admin@serwis.pl`
- Pracownik: `jan.nowak@serwis.pl`, `piotr.zielinski@serwis.pl`
- Klient: `ewa@klient.pl`, `tomasz@klient.pl`

## Funkcje dodatkowe

- widoki, funkcje i wyzwalacze w bazie (opis: `docs/widoki_wyzwalacze_funkcje.txt`)
- kalendarz wyboru terminu, wolne godziny pobierane przez AJAX, kalendarz rezerwacji dla admina
- filtrowanie oferty według kategorii i dostępności
- reset hasła przez administratora (hasło tymczasowe) lub mailem po skonfigurowaniu SMTP
- historia zmian statusów, dni wolne i urlopy pracowników
- statystyki na dashboardzie, eksport rezerwacji do CSV
- testy automatyczne logiki rezerwacji
- limit prób logowania, zmiana hasła, tokeny CSRF

Pełna dokumentacja: [docs/dokumentacja.md](docs/dokumentacja.md)
