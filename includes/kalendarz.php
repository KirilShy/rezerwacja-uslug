<?php

// miesiac z adresu (?miesiac=2026-12) albo biezacy; zwraca pierwszy dzien miesiaca
function wybranyMiesiac(string $wartosc, ?string $najwczesniej = null): string
{
    $d = DateTime::createFromFormat('!Y-m', $wartosc);
    $miesiac = $d && $d->format('Y-m') === $wartosc ? $d->format('Y-m-01') : date('Y-m-01');

    return $najwczesniej && $miesiac < $najwczesniej ? $najwczesniej : $miesiac;
}

// siatka miesiaca od poniedzialku; $komorka(data) zwraca HTML zawartosci dnia,
// $adres to adres strony, do ktorego doklejamy &miesiac= w strzalkach
function kalendarz(string $miesiac, callable $komorka, string $adres, ?string $najwczesniej = null): void
{
    $nazwyMiesiecy = [1 => 'Styczen', 'Luty', 'Marzec', 'Kwiecien', 'Maj', 'Czerwiec', 'Lipiec',
        'Sierpien', 'Wrzesien', 'Pazdziernik', 'Listopad', 'Grudzien'];

    $pierwszy = new DateTimeImmutable($miesiac);
    $poprzedni = $pierwszy->modify('-1 month')->format('Y-m');
    $nastepny = $pierwszy->modify('+1 month')->format('Y-m');
    // ile pustych pol przed 1. dniem (poniedzialek = 1)
    $przesuniecie = (int) $pierwszy->format('N') - 1;
    $dni = (int) $pierwszy->format('t');
    $laczy = str_contains($adres, '?') ? '&' : '?';
    ?>
    <div class="kalendarz">
        <div class="kalendarz-naglowek">
            <?php if (!$najwczesniej || $pierwszy->modify('-1 month')->format('Y-m-01') >= $najwczesniej): ?>
                <a href="<?= e($adres . $laczy . 'miesiac=' . $poprzedni) ?>" aria-label="Poprzedni miesiac">&larr;</a>
            <?php else: ?>
                <span></span>
            <?php endif; ?>
            <strong><?= $nazwyMiesiecy[(int) $pierwszy->format('n')] ?> <?= $pierwszy->format('Y') ?></strong>
            <a href="<?= e($adres . $laczy . 'miesiac=' . $nastepny) ?>" aria-label="Nastepny miesiac">&rarr;</a>
        </div>
        <div class="kalendarz-siatka">
            <?php foreach (['Pn', 'Wt', 'Sr', 'Cz', 'Pt', 'So', 'Nd'] as $d): ?>
                <span class="kalendarz-dzien-tygodnia"><?= $d ?></span>
            <?php endforeach; ?>
            <?php for ($i = 0; $i < $przesuniecie; $i++): ?>
                <span></span>
            <?php endfor; ?>
            <?php for ($nr = 1; $nr <= $dni; $nr++): ?>
                <?= $komorka($pierwszy->format('Y-m-') . sprintf('%02d', $nr)) ?>
            <?php endfor; ?>
        </div>
    </div>
    <?php
}
