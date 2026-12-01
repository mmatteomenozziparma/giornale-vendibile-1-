<?php
/**
 * Collaudo del servizio di posta: mostra la configurazione, controlla i record
 * DNS del dominio del mittente e spedisce un'email di prova mostrando il
 * dialogo con il server.
 *
 * Uso:    php bin/prova-email.php destinatario@esempio.it
 *
 * Da eseguire dopo aver compilato le voci MAIL_... e SMTP_... nel file .env.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/src/bootstrap.php';

$a = $argv[1] ?? '';
if (filter_var($a, FILTER_VALIDATE_EMAIL) === false) {
    fwrite(STDERR, "Uso: php bin/prova-email.php destinatario@esempio.it\n");
    exit(1);
}
$driver = Config::get('MAIL_DRIVER', 'log');
$mittente = Config::get('MAIL_MITTENTE', 'no-reply@localhost');
$dominio = (string) substr((string) strrchr($mittente, '@'), 1);
$problemi = 0;

echo "CONFIGURAZIONE\n";
echo "  Modalità (MAIL_DRIVER):  $driver\n";
echo "  Mittente:                " . Config::get('MAIL_NOME_MITTENTE', 'Il Torrente') . " <$mittente>\n";
if ($driver === 'smtp') {
    echo '  Server:                  ' . Config::get('SMTP_HOST', '(mancante)') . ':' . Config::get('SMTP_PORTA', '587') . ' · sicurezza ' . Config::get('SMTP_SICUREZZA', 'tls') . "\n";
    echo '  Utente:                  ' . (Config::get('SMTP_UTENTE') !== '' ? Config::get('SMTP_UTENTE') : '(nessuno)') . ' · password ' . (Config::get('SMTP_PASSWORD') !== '' ? 'impostata' : 'NON impostata') . "\n";
}
if ($driver === 'log') {
    echo "  ! Con MAIL_DRIVER=log le email NON partono: finiscono in storage/email.log. In produzione usare smtp.\n";
    $problemi++;
}
if (str_ends_with($dominio, '.example') || $dominio === 'localhost') {
    echo "  ! Il mittente usa un dominio di esempio: impostare MAIL_MITTENTE con un indirizzo del proprio dominio.\n";
    $problemi++;
}

echo "\nDNS DEL DOMINIO $dominio (servono perché le email non finiscano nello spam)\n";
$txt = static function (string $nome): ?array {
    $righe = @dns_get_record($nome, DNS_TXT);
    return $righe === false ? null : array_column($righe, 'txt');
};
$spf = $txt($dominio);
$dmarc = $txt('_dmarc.' . $dominio);
if ($spf === null) {
    echo "  ? Impossibile interrogare il DNS da questo computer: controllare i record a mano.\n";
} else {
    $haSpf = (bool) preg_grep('/^v=spf1/i', $spf);
    $haDmarc = (bool) preg_grep('/^v=DMARC1/i', $dmarc ?? []);
    echo '  SPF:    ' . ($haSpf ? 'presente' : 'MANCANTE: aggiungere un record TXT "v=spf1 ..." che autorizzi il server di posta') . "\n";
    echo '  DMARC:  ' . ($haDmarc ? 'presente' : 'MANCANTE: aggiungere un record TXT su _dmarc.' . $dominio) . "\n";
    echo "  DKIM:   si attiva nel pannello del fornitore di posta (qui non è verificabile senza conoscere il selettore)\n";
    $problemi += ($haSpf ? 0 : 1) + ($haDmarc ? 0 : 1);
}

echo "\nINVIO DI PROVA a $a\n";
Mailer::$dialogo = [];
$riuscito = Mailer::prova($a);
foreach (Mailer::$dialogo as $riga) {
    echo "  $riga\n";
}
if ($riuscito) {
    echo $driver === 'log' ? "  Messaggio scritto in storage/email.log (non spedito).\n" : "  INVIATO. Controllare che arrivi nella posta in arrivo e non nello spam.\n";
} else {
    echo '  NON INVIATO: ' . Mailer::$ultimoErrore . "\n";
}
echo "\n" . ($riuscito && $problemi === 0 ? 'ESITO: tutto a posto.' : ($riuscito ? "ESITO: invio riuscito, ma ci sono $problemi punti da sistemare (segnati sopra)." : 'ESITO: invio NON riuscito.')) . "\n";
exit($riuscito ? 0 : 1);
