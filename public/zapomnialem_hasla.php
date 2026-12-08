<?php
require __DIR__ . '/../includes/wspolne.php';
require __DIR__ . '/../includes/poczta.php';

if (zalogowany()) {
    przekieruj(adresPanelu($_SESSION['user_rola']));
}

$wyslano = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && defined('SMTP_HOST')) {
    sprawdzCsrf();

    $email = mb_strtolower(postTekst('email'));

    $stmt = $pdo->prepare('SELECT id, imie FROM uzytkownicy WHERE email = ? AND aktywny = 1');
    $stmt->execute([$email]);
    $uzytkownik = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($uzytkownik) {
        // najwyzej 3 linki na godzine dla jednego konta, zeby nie dalo sie zasypac skrzynki
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM resety_hasla WHERE uzytkownik_id = ? AND data_utworzenia > NOW() - INTERVAL 1 HOUR');
        $stmt->execute([$uzytkownik['id']]);

        if ($stmt->fetchColumn() < 3) {
            // w bazie zapisujemy tylko skrot tokenu; sam token jest wylacznie w linku w mailu
            $token = bin2hex(random_bytes(32));
            $stmt = $pdo->prepare('INSERT INTO resety_hasla (uzytkownik_id, token_hash, wygasa) VALUES (?, ?, NOW() + INTERVAL 1 HOUR)');
            $stmt->execute([$uzytkownik['id'], hash('sha256', $token)]);

            wyslijMail(
                $email,
                'Reset hasla - serwis komputerowy',
                "Czesc {$uzytkownik['imie']},\n\n"
                . "aby ustawic nowe haslo, otworz link (wazny 1 godzine):\n"
                . adresStrony() . '/public/nowe_haslo.php?token=' . $token . "\n\n"
                . 'Jesli to nie Ty prosiles o reset, zignoruj ta wiadomosc.'
            );
        }
    }

    // ten sam komunikat dla istniejacego i nieistniejacego emaila, zeby nie zdradzac, kto ma konto
    $wyslano = true;
}

naglowekStrony('Reset hasla', menuGlowne());
?>
<?php if ($wyslano): ?>
    <p class="sukces" role="alert">Jesli konto o tym adresie istnieje, wyslalismy na nie link do ustawienia nowego hasla. Link jest wazny 1 godzine.</p>
<?php endif; ?>

<?php if (defined('SMTP_HOST')): ?>
    <form method="post">
        <?= csrfPole() ?>
        <p>Podaj email konta, a wyslemy link do ustawienia nowego hasla.</p>
        <label>Email: <input type="email" name="email" maxlength="100" autocomplete="email" required></label>
        <button type="submit">Wyslij link</button>
    </form>
<?php else: ?>
    <?php // bez skonfigurowanej poczty nie udajemy, ze wyslalismy maila ?>
    <div class="karta">
        <p>Aby odzyskac dostep do konta, skontaktuj sie z serwisem.</p>
        <p>Administrator ustawi Ci haslo tymczasowe, ktore po zalogowaniu zmienisz w zakladce „Moje konto” → „Zmien haslo”.</p>
    </div>
<?php endif; ?>

<p class="pod-formularzem"><a href="logowanie.php">Wroc do logowania</a></p>
<?php
stopkaStrony();
