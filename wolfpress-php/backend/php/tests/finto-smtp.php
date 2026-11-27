<?php
/**
 * Finto server SMTP per le prove locali: accetta le email senza spedirle e le
 * scrive nel file indicato. Uso:  php tests/finto-smtp.php PORTA FILE
 */
[, $porta, $file] = $argv + [null, '2525', 'php://stdout'];
$server = stream_socket_server("tcp://127.0.0.1:$porta", $errno, $errore) or exit("Porta occupata: $errore\n");
while ($cliente = @stream_socket_accept($server, 600)) {
    fwrite($cliente, "220 finto-smtp pronto\r\n");
    $dati = false;
    $messaggio = '';
    while (($riga = fgets($cliente)) !== false) {
        if ($dati) {
            if (rtrim($riga, "\r\n") === '.') {
                file_put_contents($file, $messaggio . "\n=====\n", FILE_APPEND);
                fwrite($cliente, "250 ricevuto\r\n");
                $dati = false;
                $messaggio = '';
            } else {
                $messaggio .= $riga;
            }
            continue;
        }
        $comando = strtoupper(substr($riga, 0, 4));
        if ($comando === 'EHLO') {
            fwrite($cliente, "250-finto-smtp\r\n250 AUTH LOGIN\r\n");
        } elseif ($comando === 'AUTH') {
            fwrite($cliente, "334 VXNlcm5hbWU6\r\n");
            fgets($cliente);
            fwrite($cliente, "334 UGFzc3dvcmQ6\r\n");
            $password = base64_decode(trim((string) fgets($cliente)));
            fwrite($cliente, $password === 'segreta' ? "235 autenticato\r\n" : "535 credenziali errate\r\n");
        } elseif ($comando === 'DATA') {
            fwrite($cliente, "354 invia il messaggio\r\n");
            $dati = true;
        } elseif ($comando === 'QUIT') {
            fwrite($cliente, "221 ciao\r\n");
            break;
        } else {
            fwrite($cliente, "250 ok\r\n");
        }
    }
    fclose($cliente);
}
