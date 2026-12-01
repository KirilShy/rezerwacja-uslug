<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/wspolne.php';
require_once __DIR__ . '/../includes/terminy.php';

// filtry oferty z adresu: kategoria, tylko dostepne uslugi, wolne terminy w wybranym dniu
$get = fn (string $klucz): string => is_string($_GET[$klucz] ?? null) ? trim($_GET[$klucz]) : '';

$wybranaKategoria = liczba($get('kategoria'));
$tylkoDostepne = $get('dostepne') === '1';
$dzien = poprawnaData($get('dzien'));

if ($dzien && $dzien < date('Y-m-d')) {
    $dzien = null;
}

$wszystkieKategorie = $pdo->query('SELECT id, nazwa FROM kategorie_uslug ORDER BY nazwa')->fetchAll(PDO::FETCH_ASSOC);

// widok v_oferta: aktywne uslugi z kategoria i liczba pracownikow, ktorzy je wykonuja
$stmt = $pdo->prepare(
    'SELECT * FROM v_oferta
     WHERE (? = 0 OR kategoria_id = ?)
       AND (? = 0 OR liczba_pracownikow > 0)
     ORDER BY kategoria, nazwa'
);
$stmt->execute([$wybranaKategoria, $wybranaKategoria, (int) $tylkoDostepne]);

$kategorie = [];

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $usluga) {
    // przy wybranym dniu liczymy wolne godziny u wszystkich pracownikow wykonujacych usluge
    if ($dzien) {
        $usluga['wolne'] = 0;

        foreach (pracownicyUslugi($pdo, (int) $usluga['id']) as $p) {
            $usluga['wolne'] += count(wolneTerminy($pdo, (int) $p['id'], $dzien, (int) $usluga['czas_trwania']));
        }

        if ($usluga['wolne'] === 0) {
            continue;
        }
    }

    $kategorie[$usluga['kategoria_id']] ??= [
        'nazwa' => $usluga['kategoria'],
        'opis' => $usluga['kategoria_opis'],
        'uslugi' => [],
    ];
    $kategorie[$usluga['kategoria_id']]['uslugi'][] = $usluga;
}

naglowekStrony('Serwis komputerowy - rezerwacja usług', menuGlowne());
?>
    <form method="get" class="filtry">
        <label>Kategoria:
            <select name="kategoria">
                <option value="">wszystkie</option>
                <?php foreach ($wszystkieKategorie as $k): ?>
                    <option value="<?= (int) $k['id'] ?>"<?= (int) $k['id'] === $wybranaKategoria ? ' selected' : '' ?>><?= e($k['nazwa']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Wolne terminy w dniu:
            <input type="date" name="dzien" min="<?= date('Y-m-d') ?>" value="<?= e($dzien ?? '') ?>">
        </label>
        <label class="pole-wyboru">
            <input type="checkbox" name="dostepne" value="1"<?= $tylkoDostepne ? ' checked' : '' ?>>
            tylko dostępne usługi
        </label>
        <button type="submit">Filtruj</button>
    </form>

    <?php if ($dzien): ?>
        <p>Usługi z wolnym terminem w dniu <?= data($dzien) ?>. <a href="index.php">Pokaż całą ofertę</a></p>
    <?php endif; ?>

    <div class="uslugi">
        <?php foreach ($kategorie as $kategoria): ?>
            <section class="kategoria">
                <h2><?= e($kategoria['nazwa']) ?></h2>

                <?php if ($kategoria['opis']): ?>
                    <p><?= e($kategoria['opis']) ?></p>
                <?php endif; ?>

                <ul>
                    <?php foreach ($kategoria['uslugi'] as $usluga): ?>
                        <li>
                            <strong><a href="usluga.php?id=<?= (int) $usluga['id'] ?>"><?= e($usluga['nazwa']) ?></a></strong>
                            - <?= (int) $usluga['czas_trwania'] ?> min
                            - <?= cena($usluga['cena']) ?>

                            <?php if ($dzien): ?>
                                <br><a href="rezerwacja.php?usluga=<?= (int) $usluga['id'] ?>"><?= (int) $usluga['wolne'] ?> wolnych godzin</a>
                            <?php elseif (!$usluga['liczba_pracownikow']): ?>
                                <br><small>chwilowo niedostępna</small>
                            <?php endif; ?>

                            <?php if ($usluga['opis']): ?>
                                <p><?= e($usluga['opis']) ?></p>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endforeach; ?>

        <?php if (!$kategorie): ?>
            <p>Brak usług spełniających wybrane kryteria.</p>
        <?php endif; ?>
    </div>
<?php
stopkaStrony();
