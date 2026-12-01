-- tworzy baze od nowa: wczesniejsze dane w rezerwacja_uslug zostana usuniete
DROP DATABASE IF EXISTS rezerwacja_uslug;
CREATE DATABASE IF NOT EXISTS rezerwacja_uslug CHARACTER SET utf8mb4;
USE rezerwacja_uslug;

CREATE TABLE uzytkownicy (
    id INT AUTO_INCREMENT PRIMARY KEY,
    imie VARCHAR(50) NOT NULL,
    nazwisko VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    haslo VARCHAR(255) NOT NULL,
    telefon VARCHAR(20),
    rola ENUM('klient', 'pracownik', 'administrator') NOT NULL DEFAULT 'klient',
    aktywny TINYINT(1) NOT NULL DEFAULT 1,
    data_utworzenia TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE kategorie_uslug (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nazwa VARCHAR(100) NOT NULL,
    opis TEXT
);

CREATE TABLE uslugi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kategoria_id INT NOT NULL,
    nazwa VARCHAR(100) NOT NULL,
    opis TEXT,
    czas_trwania INT NOT NULL,
    cena DECIMAL(8,2) NOT NULL,
    aktywna TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (kategoria_id) REFERENCES kategorie_uslug(id) ON DELETE RESTRICT,
    CHECK (czas_trwania > 0),
    CHECK (cena >= 0)
);

CREATE TABLE pracownicy (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uzytkownik_id INT NOT NULL UNIQUE,
    opis TEXT,
    aktywny TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (uzytkownik_id) REFERENCES uzytkownicy(id) ON DELETE RESTRICT
);

CREATE TABLE pracownicy_uslugi (
    pracownik_id INT NOT NULL,
    usluga_id INT NOT NULL,
    PRIMARY KEY (pracownik_id, usluga_id),
    FOREIGN KEY (pracownik_id) REFERENCES pracownicy(id) ON DELETE CASCADE,
    FOREIGN KEY (usluga_id) REFERENCES uslugi(id) ON DELETE CASCADE
);

CREATE TABLE dostepnosc_pracownikow (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pracownik_id INT NOT NULL,
    dzien_tygodnia TINYINT NOT NULL COMMENT '1-poniedzialek ... 7-niedziela',
    godzina_od TIME NOT NULL,
    godzina_do TIME NOT NULL,
    FOREIGN KEY (pracownik_id) REFERENCES pracownicy(id) ON DELETE CASCADE,
    UNIQUE KEY uq_pracownik_dzien (pracownik_id, dzien_tygodnia),
    CHECK (dzien_tygodnia BETWEEN 1 AND 7),
    CHECK (godzina_do > godzina_od)
);

CREATE TABLE dni_wolne (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pracownik_id INT NOT NULL,
    data_od DATE NOT NULL,
    data_do DATE NOT NULL,
    powod VARCHAR(255),
    FOREIGN KEY (pracownik_id) REFERENCES pracownicy(id) ON DELETE CASCADE,
    INDEX idx_pracownik_daty (pracownik_id, data_od, data_do),
    CHECK (data_do >= data_od)
);

CREATE TABLE rezerwacje (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uzytkownik_id INT NOT NULL,
    pracownik_id INT NOT NULL,
    usluga_id INT NOT NULL,
    data_rezerwacji DATE NOT NULL,
    godzina_od TIME NOT NULL,
    godzina_do TIME NOT NULL,
    status ENUM('oczekujaca', 'potwierdzona', 'zrealizowana', 'anulowana') NOT NULL DEFAULT 'oczekujaca',
    komentarz TEXT,
    data_utworzenia TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uzytkownik_id) REFERENCES uzytkownicy(id) ON DELETE RESTRICT,
    FOREIGN KEY (pracownik_id) REFERENCES pracownicy(id) ON DELETE RESTRICT,
    FOREIGN KEY (usluga_id) REFERENCES uslugi(id) ON DELETE RESTRICT,
    CHECK (godzina_do > godzina_od),
    INDEX idx_pracownik_data (pracownik_id, data_rezerwacji),
    INDEX idx_uzytkownik (uzytkownik_id)
);

CREATE TABLE historia_statusow (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rezerwacja_id INT NOT NULL,
    status_przed ENUM('oczekujaca', 'potwierdzona', 'zrealizowana', 'anulowana') NULL COMMENT 'NULL przy utworzeniu rezerwacji',
    status_po ENUM('oczekujaca', 'potwierdzona', 'zrealizowana', 'anulowana') NOT NULL,
    zmienil_id INT NULL,
    data_zmiany TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (rezerwacja_id) REFERENCES rezerwacje(id) ON DELETE CASCADE,
    FOREIGN KEY (zmienil_id) REFERENCES uzytkownicy(id) ON DELETE SET NULL,
    INDEX idx_rezerwacja (rezerwacja_id, data_zmiany)
);

CREATE TABLE proby_logowania (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL,
    adres_ip VARCHAR(45) NOT NULL,
    data_proby TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email_data (email, data_proby)
);

CREATE TABLE resety_hasla (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uzytkownik_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL COMMENT 'sha256 tokenu; sam token jest tylko w mailu',
    wygasa DATETIME NOT NULL,
    uzyty TINYINT(1) NOT NULL DEFAULT 0,
    data_utworzenia TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uzytkownik_id) REFERENCES uzytkownicy(id) ON DELETE CASCADE,
    UNIQUE KEY uq_token (token_hash)
);

-- ===== funkcje, widoki i wyzwalacze =====
-- DELIMITER zmienia znak konca polecenia, zeby srednik wewnatrz BEGIN ... END nie konczyl definicji

DELIMITER $$

-- liczba aktywnych rezerwacji pracownika nachodzacych na podany przedzial;
-- dwie wizyty koliduja, gdy nowa zaczyna sie przed koncem istniejacej i konczy po jej poczatku
CREATE FUNCTION f_koliduje(p_pracownik INT, p_data DATE, p_od TIME, p_do TIME, p_pomin_id INT)
RETURNS INT
READS SQL DATA
BEGIN
    DECLARE ile INT;

    SELECT COUNT(*) INTO ile
    FROM rezerwacje
    WHERE pracownik_id = p_pracownik
      AND data_rezerwacji = p_data
      AND id <> p_pomin_id
      AND status IN ('oczekujaca', 'potwierdzona')
      AND godzina_od < p_do
      AND godzina_do > p_od;

    RETURN ile;
END$$

-- przychod ze zrealizowanych wizyt w podanym okresie
CREATE FUNCTION f_przychod(p_od DATE, p_do DATE)
RETURNS DECIMAL(10,2)
READS SQL DATA
BEGIN
    DECLARE suma DECIMAL(10,2);

    SELECT COALESCE(SUM(u.cena), 0) INTO suma
    FROM rezerwacje r
    JOIN uslugi u ON u.id = r.usluga_id
    WHERE r.status = 'zrealizowana'
      AND r.data_rezerwacji BETWEEN p_od AND p_do;

    RETURN suma;
END$$

-- baza sama nie pozwoli zapisac nachodzacych na siebie wizyt, nawet z pominieciem aplikacji
CREATE TRIGGER trg_rezerwacje_kolizja_dodanie
BEFORE INSERT ON rezerwacje
FOR EACH ROW
BEGIN
    IF NEW.status IN ('oczekujaca', 'potwierdzona')
       AND f_koliduje(NEW.pracownik_id, NEW.data_rezerwacji, NEW.godzina_od, NEW.godzina_do, 0) > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Termin koliduje z inna rezerwacja';
    END IF;
END$$

CREATE TRIGGER trg_rezerwacje_kolizja_zmiana
BEFORE UPDATE ON rezerwacje
FOR EACH ROW
BEGIN
    IF NEW.status IN ('oczekujaca', 'potwierdzona')
       AND f_koliduje(NEW.pracownik_id, NEW.data_rezerwacji, NEW.godzina_od, NEW.godzina_do, NEW.id) > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Termin koliduje z inna rezerwacja';
    END IF;
END$$

-- historia statusow zapisuje sie sama; aplikacja ustawia @zmienil_id na id zalogowanego uzytkownika
CREATE TRIGGER trg_rezerwacje_historia_dodanie
AFTER INSERT ON rezerwacje
FOR EACH ROW
BEGIN
    INSERT INTO historia_statusow (rezerwacja_id, status_przed, status_po, zmienil_id)
    VALUES (NEW.id, NULL, NEW.status, @zmienil_id);
END$$

CREATE TRIGGER trg_rezerwacje_historia_zmiana
AFTER UPDATE ON rezerwacje
FOR EACH ROW
BEGIN
    IF NEW.status <> OLD.status THEN
        INSERT INTO historia_statusow (rezerwacja_id, status_przed, status_po, zmienil_id)
        VALUES (NEW.id, OLD.status, NEW.status, @zmienil_id);
    END IF;
END$$

-- email zawsze malymi literami i bez spacji, wiec Ewa@Klient.pl i ewa@klient.pl to ten sam login
CREATE TRIGGER trg_uzytkownicy_email_dodanie
BEFORE INSERT ON uzytkownicy
FOR EACH ROW
BEGIN
    SET NEW.email = LOWER(TRIM(NEW.email));
END$$

CREATE TRIGGER trg_uzytkownicy_email_zmiana
BEFORE UPDATE ON uzytkownicy
FOR EACH ROW
BEGIN
    SET NEW.email = LOWER(TRIM(NEW.email));
END$$

DELIMITER ;

-- rezerwacje ze wszystkimi danymi potrzebnymi na listach (klient, pracownik, usluga, cena)
CREATE VIEW v_rezerwacje AS
SELECT r.id, r.uzytkownik_id, r.pracownik_id, r.usluga_id,
       r.data_rezerwacji, r.godzina_od, r.godzina_do, r.status, r.komentarz, r.data_utworzenia,
       CONCAT(kl.imie, ' ', kl.nazwisko) AS klient, kl.email AS klient_email, kl.telefon AS klient_telefon,
       CONCAT(pu.imie, ' ', pu.nazwisko) AS pracownik,
       u.nazwa AS usluga, u.cena, u.czas_trwania, k.nazwa AS kategoria,
       (r.status IN ('oczekujaca', 'potwierdzona') AND TIMESTAMP(r.data_rezerwacji, r.godzina_od) > NOW()) AS przyszla
FROM rezerwacje r
JOIN uzytkownicy kl ON kl.id = r.uzytkownik_id
JOIN pracownicy p ON p.id = r.pracownik_id
JOIN uzytkownicy pu ON pu.id = p.uzytkownik_id
JOIN uslugi u ON u.id = r.usluga_id
JOIN kategorie_uslug k ON k.id = u.kategoria_id;

-- liczba rezerwacji i przychod dla kazdej uslugi
CREATE VIEW v_statystyki_uslug AS
SELECT u.id, u.nazwa, u.aktywna,
       COUNT(r.id) AS wszystkie,
       COALESCE(SUM(r.status <> 'anulowana'), 0) AS bez_anulowanych,
       COALESCE(SUM(r.status = 'zrealizowana'), 0) AS zrealizowane,
       COALESCE(SUM(CASE WHEN r.status = 'zrealizowana' THEN u.cena END), 0) AS przychod
FROM uslugi u
LEFT JOIN rezerwacje r ON r.usluga_id = u.id
GROUP BY u.id, u.nazwa, u.aktywna;

-- aktywne uslugi z kategoria i liczba pracownikow, ktorzy moga je wykonac
CREATE VIEW v_oferta AS
SELECT u.id, u.nazwa, u.opis, u.czas_trwania, u.cena,
       k.id AS kategoria_id, k.nazwa AS kategoria, k.opis AS kategoria_opis,
       (SELECT COUNT(*)
        FROM pracownicy_uslugi pu
        JOIN pracownicy p ON p.id = pu.pracownik_id
        JOIN uzytkownicy us ON us.id = p.uzytkownik_id
        WHERE pu.usluga_id = u.id AND p.aktywny = 1 AND us.aktywny = 1) AS liczba_pracownikow
FROM uslugi u
JOIN kategorie_uslug k ON k.id = u.kategoria_id
WHERE u.aktywna = 1;

-- Dane testowe (haslo dla wszystkich kont: haslo123)

INSERT INTO uzytkownicy (imie, nazwisko, email, haslo, telefon, rola) VALUES
('Anna', 'Kowalska', 'admin@serwis.pl', '$2y$12$E.BY5eN5wUDxkKujGJcu6eP8m4kaExo4UwlXwyNTwYEGg5ZE2AuES', '600100100', 'administrator'),
('Jan', 'Nowak', 'jan.nowak@serwis.pl', '$2y$12$E.BY5eN5wUDxkKujGJcu6eP8m4kaExo4UwlXwyNTwYEGg5ZE2AuES', '600200200', 'pracownik'),
('Piotr', 'Zielinski', 'piotr.zielinski@serwis.pl', '$2y$12$E.BY5eN5wUDxkKujGJcu6eP8m4kaExo4UwlXwyNTwYEGg5ZE2AuES', '600300300', 'pracownik'),
('Ewa', 'Wisniewska', 'ewa@klient.pl', '$2y$12$E.BY5eN5wUDxkKujGJcu6eP8m4kaExo4UwlXwyNTwYEGg5ZE2AuES', '600400400', 'klient'),
('Tomasz', 'Wojcik', 'tomasz@klient.pl', '$2y$12$E.BY5eN5wUDxkKujGJcu6eP8m4kaExo4UwlXwyNTwYEGg5ZE2AuES', '600500500', 'klient');

INSERT INTO pracownicy (uzytkownik_id, opis) VALUES
(2, 'Naprawa laptopow i komputerow stacjonarnych'),
(3, 'Serwis sprzetu sieciowego i instalacja oprogramowania');

INSERT INTO kategorie_uslug (nazwa, opis) VALUES
('Naprawa sprzetu', 'Diagnostyka i naprawa komputerow oraz laptopow'),
('Oprogramowanie', 'Instalacja i konfiguracja oprogramowania'),
('Sieci', 'Konfiguracja routerow i sieci domowych');

INSERT INTO uslugi (kategoria_id, nazwa, opis, czas_trwania, cena) VALUES
(1, 'Diagnostyka komputera', 'Sprawdzenie sprzetu i wykrycie usterki', 30, 50.00),
(1, 'Wymiana dysku SSD', 'Wymiana dysku i migracja systemu', 60, 150.00),
(2, 'Instalacja systemu Windows', 'Czysta instalacja systemu operacyjnego', 90, 120.00),
(1, 'Czyszczenie laptopa', 'Czyszczenie ukladu chlodzenia i wymiana pasty', 45, 90.00),
(3, 'Konfiguracja routera', 'Ustawienie sieci WiFi i zabezpieczen', 60, 100.00);

INSERT INTO pracownicy_uslugi (pracownik_id, usluga_id) VALUES
(1, 1), (1, 2), (1, 4), (2, 1), (2, 3), (2, 5);

INSERT INTO dostepnosc_pracownikow (pracownik_id, dzien_tygodnia, godzina_od, godzina_do) VALUES
(1, 1, '09:00:00', '17:00:00'),
(1, 2, '09:00:00', '17:00:00'),
(1, 3, '09:00:00', '17:00:00'),
(1, 4, '09:00:00', '17:00:00'),
(1, 5, '09:00:00', '15:00:00'),
(2, 1, '10:00:00', '18:00:00'),
(2, 3, '10:00:00', '18:00:00'),
(2, 5, '10:00:00', '18:00:00'),
(2, 6, '09:00:00', '13:00:00');

-- daty liczone od dnia importu, zeby zawsze byly wizyty dzisiejsze, przyszle i zakonczone
INSERT INTO dni_wolne (pracownik_id, data_od, data_do, powod) VALUES
(2, CURDATE() + INTERVAL 14 DAY, CURDATE() + INTERVAL 20 DAY, 'Urlop');

-- kazda rezerwacja powstaje jako oczekujaca, a statusy zmienia pracownik lub klient;
-- historie statusow zapisuja wyzwalacze, @zmienil_id wskazuje, kto wykonal operacje
SET @zmienil_id = 4;
INSERT INTO rezerwacje (uzytkownik_id, pracownik_id, usluga_id, data_rezerwacji, godzina_od, godzina_do, komentarz) VALUES
(4, 1, 1, CURDATE() - INTERVAL 14 DAY, '10:00:00', '10:30:00', 'Komputer sie przegrzewa'),
(4, 2, 5, CURDATE() - INTERVAL 3 DAY, '11:00:00', '12:00:00', NULL),
(4, 1, 2, CURDATE() + INTERVAL 7 DAY, '10:00:00', '11:00:00', 'Laptop nie widzi dysku');

SET @zmienil_id = 5;
INSERT INTO rezerwacje (uzytkownik_id, pracownik_id, usluga_id, data_rezerwacji, godzina_od, godzina_do, komentarz) VALUES
(5, 2, 3, CURDATE() - INTERVAL 7 DAY, '12:00:00', '13:30:00', NULL),
(5, 1, 2, CURDATE(), '13:00:00', '14:00:00', 'Odbior po wymianie dysku'),
(5, 2, 1, CURDATE() + INTERVAL 7 DAY, '14:00:00', '14:30:00', NULL);

SET @zmienil_id = 2;
UPDATE rezerwacje SET status = 'potwierdzona' WHERE id IN (1, 5);
UPDATE rezerwacje SET status = 'zrealizowana' WHERE id = 1;

SET @zmienil_id = 3;
UPDATE rezerwacje SET status = 'zrealizowana' WHERE id = 4;
UPDATE rezerwacje SET status = 'potwierdzona' WHERE id = 6;

SET @zmienil_id = 4;
UPDATE rezerwacje SET status = 'anulowana' WHERE id = 2;

SET @zmienil_id = NULL;
