<?php
require __DIR__ . '/../includes/wspolne.php';

$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
$blad = '';

// token jest wazny, jesli jego skrot jest w bazie, nie byl uzyty i nie minela godzina
$stmt = $pdo->prepare(
    'SELECT r.id, r.uzytkownik_id
     FROM resety_hasla r
     JOIN uzytkownicy u ON u.id = r.uzytkownik_id
     WHERE r.token_hash = ? AND r.uzyty = 0 AND r.wygasa > NOW() AND u.aktywny = 1'
);
$stmt->execute([hash('sha256', $token)]);
$reset = $stmt->fetch(PDO::FETCH_ASSOC);

if ($reset && $_SERVER['REQUEST_METHOD'] === 'POST') {
    sprawdzCsrf();

    $haslo = is_string($_POST['haslo'] ?? null) ? $_POST['haslo'] : '';
    $haslo2 = is_string($_POST['haslo2'] ?? null) ? $_POST['haslo2'] : '';

    if (strlen($haslo) < 6) {
        $blad = 'Haslo musi miec co najmniej 6 znakow.';
    } elseif ($haslo !== $haslo2) {
        $blad = 'Hasla nie sa takie same.';
    } else {
        // nowe haslo i uniewaznienie wszystkich linkow tego konta w jednej transakcji
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('UPDATE uzytkownicy SET haslo = ? WHERE id = ?');
        $stmt->execute([password_hash($haslo, PASSWORD_DEFAULT), $reset['uzytkownik_id']]);
        $stmt = $pdo->prepare('UPDATE resety_hasla SET uzyty = 1 WHERE uzytkownik_id = ?');
        $stmt->execute([$reset['uzytkownik_id']]);
        $pdo->commit();

        ustawKomunikat('sukces', 'Haslo zostalo zmienione. Mozesz sie zalogowac.');
        przekieruj('logowanie.php');
    }
}

naglowekStrony('Nowe haslo', menuGlowne());
?>
<?php if (!$reset): ?>
    <p class="blad" role="alert">Link jest nieprawidlowy, zostal juz uzyty albo wygasl. <a href="zapomnialem_hasla.php">Wyslij nowy link</a>.</p>
<?php else: ?>
    <?php if ($blad): ?>
        <p class="blad" role="alert"><?= e($blad) ?></p>
    <?php endif; ?>
    <form method="post">
        <?= csrfPole() ?>
        <label>Nowe haslo: <input type="password" name="haslo" minlength="6" autocomplete="new-password" required></label>
        <label>Powtorz haslo: <input type="password" name="haslo2" minlength="6" autocomplete="new-password" required></label>
        <button type="submit">Ustaw haslo</button>
    </form>
<?php endif; ?>
<?php
stopkaStrony();
