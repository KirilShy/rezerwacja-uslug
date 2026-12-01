<?php

// Skopiuj ten plik jako config.local.php i wpisz swoje dane.
// config.local.php nie jest wysylany do repozytorium (patrz .gitignore).

define('DB_HOST', 'localhost');
define('DB_NAME', 'rezerwacja_uslug');
define('DB_USER', 'root');
define('DB_PASS', '');

// opcjonalnie: adres strony do linkow w mailach i serwer SMTP do wysylki maili;
// bez SMTP maile zapisuja sie do pliku logs/poczta.log
// define('ADRES_STRONY', 'http://rezerwacja-uslug.example.com');
// define('SMTP_HOST', 'smtp.gmail.com');
// define('SMTP_PORT', 587);
// define('SMTP_UZYTKOWNIK', 'adres@gmail.com');
// define('SMTP_HASLO', 'haslo aplikacji');
// define('MAIL_NADAWCA', 'adres@gmail.com');
