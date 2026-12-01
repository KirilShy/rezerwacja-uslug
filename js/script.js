// formularz z atrybutem data-potwierdz pyta o potwierdzenie przed wyslaniem (np. usuwanie)
document.addEventListener('submit', function (zdarzenie) {
    const pytanie = zdarzenie.target.dataset.potwierdz;

    if (pytanie && !confirm(pytanie)) {
        zdarzenie.preventDefault();
    }
});

// kalendarz w rezerwacji: klikniecie dnia pobiera wolne godziny (AJAX) i pokazuje je pod kalendarzem
// bez przeladowania strony; bez JavaScriptu link w dniu prowadzi do zwyklej strony z godzinami
document.addEventListener('click', async function (zdarzenie) {
    const dzien = zdarzenie.target.closest('a[data-dzien]');
    const lista = document.getElementById('godziny-ajax');

    if (!dzien || !lista) {
        return;
    }

    zdarzenie.preventDefault();
    document.querySelectorAll('a[data-dzien]').forEach(a => a.classList.toggle('wybrany', a === dzien));
    lista.textContent = 'Ladowanie...';

    try {
        const odpowiedz = await fetch(lista.dataset.terminy + '&data=' + encodeURIComponent(dzien.dataset.dzien));
        const wynik = await odpowiedz.json();

        lista.textContent = '';

        if (!odpowiedz.ok) {
            lista.textContent = wynik.blad;
            return;
        }

        if (wynik.terminy.length === 0) {
            lista.textContent = 'Brak wolnych terminow w tym dniu.';
            return;
        }

        const naglowek = document.createElement('p');
        naglowek.textContent = 'Wolne godziny ' + dzien.dataset.dzien.split('-').reverse().join('.') + ':';
        lista.append(naglowek);

        for (const godzina of wynik.terminy) {
            const link = document.createElement('a');
            link.href = lista.dataset.adres + '&data=' + dzien.dataset.dzien + '&godzina=' + godzina;
            link.textContent = godzina;
            lista.append(link);
        }
    } catch (blad) {
        location.href = dzien.href;
    }
});
