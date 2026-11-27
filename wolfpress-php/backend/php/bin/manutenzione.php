<?php
/**
 * Pulizie automatiche previste dalle regole di conservazione dei dati:
 * registrazioni mai confermate, account inattivi (avviso e poi cancellazione),
 * ticket chiusi da tempo, consensi alla newsletter scaduti, dati tecnici vecchi.
 * I tempi sono nel file .env (voci PRIVACY_...).
 *
 * Uso:    php bin/manutenzione.php            esegue
 *         php bin/manutenzione.php --prova    mostra che cosa farebbe, senza modificare nulla
 *
 * Da programmare una volta al giorno (cron), per esempio alle 3:15:
 *   15 3 * * * php /percorso/wolfpress-php/backend/php/bin/manutenzione.php >> /var/log/wolfpress-manutenzione.log 2>&1
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/src/bootstrap.php';

$prova = in_array('--prova', $argv, true);
try {
    $esito = Privacy::manutenzione($prova);
    echo date('c') . ($prova ? ' PROVA (nessuna modifica)' : ' Manutenzione eseguita') . ': '
        . implode(', ', array_map(static fn ($nome, $quanti) => str_replace('_', ' ', $nome) . " $quanti", array_keys($esito), $esito)) . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, date('c') . ' MANUTENZIONE FALLITA: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
