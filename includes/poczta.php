<?php

use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/PHPMailer/Exception.php';
require_once __DIR__ . '/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/SMTP.php';

// adres strony do linkow w mailach; na serwerze ustawiony w config.local.php (ADRES_STRONY),
// zeby link resetu hasla nie zalezal od naglowka Host wyslanego przez przegladarke
function adresStrony(): string
{
    if (defined('ADRES_STRONY')) {
        return rtrim(ADRES_STRONY, '/');
    }

    $protokol = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http';

    return $protokol . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost:8000');
}

// wysyla maila przez SMTP (dane w config.local.php); bez konfiguracji SMTP, np. lokalnie,
// mail trafia do pliku logs/poczta.log, zeby dalo sie przetestowac link resetu hasla
function wyslijMail(string $do, string $temat, string $tresc): bool
{
    if (!defined('SMTP_HOST')) {
        $katalog = __DIR__ . '/../logs';
        if (!is_dir($katalog)) {
            mkdir($katalog);
            // log z linkami resetu hasla nie moze byc dostepny z przegladarki
            file_put_contents($katalog . '/.htaccess', "Require all denied\n");
        }
        file_put_contents(
            $katalog . '/poczta.log',
            '[' . date('Y-m-d H:i:s') . "] Do: $do\nTemat: $temat\n$tresc\n\n",
            FILE_APPEND
        );

        return true;
    }

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->Port = SMTP_PORT;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_UZYTKOWNIK;
        $mail->Password = SMTP_HASLO;
        $mail->SMTPSecure = SMTP_PORT === 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom(MAIL_NADAWCA, 'Serwis komputerowy - rezerwacje');
        $mail->addAddress($do);
        $mail->Subject = $temat;
        $mail->Body = $tresc;
        $mail->send();

        return true;
    } catch (Throwable $e) {
        // brak maila nie moze zablokowac rezerwacji ani rejestracji; blad trafia do logu serwera
        error_log('Mail nie zostal wyslany: ' . $e->getMessage());

        return false;
    }
}
