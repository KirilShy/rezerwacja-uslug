<?php

// zmienia status rezerwacji; zwraca opis bledu albo null, gdy sie udalo.
// wpis w historii dodaje wyzwalacz trg_rezerwacje_historia_zmiana, a trg_rezerwacje_kolizja_zmiana
// nie pozwoli przywrocic anulowanej wizyty na termin zajety w miedzyczasie.
// $warunek to dodatkowy warunek SQL z kodu strony (np. wlasnosc rezerwacji), nigdy z danych
// od uzytkownika - wartosci ida w $parametry
function zmienStatus(PDO $pdo, int $id, string $nowy, string $warunek = '1', array $parametry = []): ?string
{
    if (!isset(STATUSY_REZERWACJI[$nowy])) {
        return 'Niepoprawny status.';
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT status FROM rezerwacje WHERE id = ? AND ($warunek) FOR UPDATE");
    $stmt->execute(array_merge([$id], $parametry));
    $obecny = $stmt->fetchColumn();

    if ($obecny === false || $obecny === $nowy) {
        $pdo->rollBack();

        return $obecny === false ? 'Nie znaleziono rezerwacji.' : 'Rezerwacja ma juz ten status.';
    }

    try {
        $stmt = $pdo->prepare('UPDATE rezerwacje SET status = ? WHERE id = ?');
        $stmt->execute([$nowy, $id]);
    } catch (PDOException $e) {
        $pdo->rollBack();

        if (bladKolizji($e)) {
            return 'Ten termin jest juz zajety przez inna rezerwacje.';
        }

        throw $e;
    }

    $pdo->commit();

    return null;
}

// SQLSTATE 45000 to blad zgloszony przez nasz wyzwalacz (SIGNAL) przy nakladajacych sie wizytach
function bladKolizji(PDOException $e): bool
{
    return $e->getCode() === '45000';
}

function historiaStatusow(PDO $pdo, int $rezerwacjaId): array
{
    $stmt = $pdo->prepare(
        "SELECT h.status_przed, h.status_po, h.data_zmiany, CONCAT(u.imie, ' ', u.nazwisko) AS kto, u.rola
         FROM historia_statusow h
         LEFT JOIN uzytkownicy u ON u.id = h.zmienil_id
         WHERE h.rezerwacja_id = ?
         ORDER BY h.data_zmiany, h.id"
    );
    $stmt->execute([$rezerwacjaId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
