<?php
require __DIR__ . '/../includes/admin.php';
require __DIR__ . '/../includes/kalendarz.php';
require __DIR__ . '/../includes/terminy.php';

$miesiac = wybranyMiesiac(is_string($_GET['miesiac'] ?? null) ? $_GET['miesiac'] : '');
$dzien = poprawnaData(is_string($_GET['dzien'] ?? null) ? $_GET['dzien'] : '');

$koniec = date('Y-m-t', strtotime($miesiac));

// liczba aktywnych rezerwacji w kazdym dniu miesiaca
$stmt = $pdo->prepare(
    "SELECT data_rezerwacji, COUNT(*) AS ile
     FROM rezerwacje
     WHERE data_rezerwacji BETWEEN ? AND ? AND status IN ('oczekujaca', 'potwierdzona')
     GROUP BY data_rezerwacji"
);
$stmt->execute([$miesiac, $koniec]);
$rezerwacjeDnia = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// pracownicy na urlopie w dniach miesiaca (tabela dni_wolne)
$stmt = $pdo->prepare(
    "SELECT d.data_od, d.data_do, CONCAT(u.imie, ' ', u.nazwisko) AS pracownik
     FROM dni_wolne d
     JOIN pracownicy p ON p.id = d.pracownik_id
     JOIN uzytkownicy u ON u.id = p.uzytkownik_id
     WHERE d.data_od <= ? AND d.data_do >= ?"
);
$stmt->execute([$koniec, $miesiac]);
$urlopy = $stmt->fetchAll(PDO::FETCH_ASSOC);

$adres = 'admin_kalendarz.php';

naglowekAdmina('Kalendarz');
?>
<p>Liczba w dniu to aktywne rezerwacje (oczekujace i potwierdzone), litera U oznacza urlop pracownika. Kliknij dzien, aby zobaczyc wizyty.</p>

<?php
kalendarz($miesiac, function (string $data) use ($rezerwacjeDnia, $urlopy, $miesiac): string {
    $nr = (int) substr($data, 8);
    $ile = (int) ($rezerwacjeDnia[$data] ?? 0);
    $urlop = array_filter($urlopy, fn ($u) => $u['data_od'] <= $data && $u['data_do'] >= $data);
    $tytul = $urlop ? 'Urlop: ' . implode(', ', array_column($urlop, 'pracownik')) : '';

    return '<a class="kalendarz-dzien' . ($ile ? ' wolny' : '') . ($data === date('Y-m-d') ? ' dzisiaj' : '') . '"'
        . ' href="' . e('admin_kalendarz.php?miesiac=' . substr($miesiac, 0, 7) . '&dzien=' . $data) . '"'
        . ($tytul ? ' title="' . e($tytul) . '"' : '') . '>'
        . $nr . '<small>' . ($ile ?: '&nbsp;') . ($urlop ? ' U' : '') . '</small></a>';
}, $adres);
?>

<?php if ($dzien): ?>
    <?php
    $stmt = $pdo->prepare('SELECT * FROM v_rezerwacje WHERE data_rezerwacji = ? ORDER BY godzina_od');
    $stmt->execute([$dzien]);
    $wizyty = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $urlopDnia = array_filter($urlopy, fn ($u) => $u['data_od'] <= $dzien && $u['data_do'] >= $dzien);
    ?>
    <h2>Wizyty <?= data($dzien) ?></h2>
    <?php if ($urlopDnia): ?>
        <p>Na urlopie: <?= e(implode(', ', array_column($urlopDnia, 'pracownik'))) ?></p>
    <?php endif; ?>
    <?php if (!$wizyty): ?>
        <p>Brak rezerwacji w tym dniu.</p>
    <?php else: ?>
        <div class="tabela">
            <table>
                <tr><th>Godzina</th><th>Klient</th><th>Usluga</th><th>Pracownik</th><th>Status</th><th></th></tr>
                <?php foreach ($wizyty as $w): ?>
                    <tr>
                        <td><?= godzina($w['godzina_od']) ?>-<?= godzina($w['godzina_do']) ?></td>
                        <td><?= e($w['klient']) ?></td>
                        <td><?= e($w['usluga']) ?></td>
                        <td><?= e($w['pracownik']) ?></td>
                        <td><span class="status status-<?= e($w['status']) ?>"><?= e(nazwaStatusu($w['status'])) ?></span></td>
                        <td><a class="przycisk" href="wizyta.php?id=<?= (int) $w['id'] ?>">Szczegoly</a></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
<?php endif; ?>
<?php
stopkaAdmina();
