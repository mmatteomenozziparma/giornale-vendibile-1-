<?php
/**
 * Crea un backup cifrato di database e file, lo controlla e cancella quelli vecchi.
 *
 * Uso:    php bin/backup.php            crea un backup
 *         php bin/backup.php --elenco   mostra i backup presenti
 *
 * Da programmare ogni notte (cron), per esempio alle 2:30:
 *   30 2 * * * php /percorso/wolfpress-php/backend/php/bin/backup.php >> /var/log/wolfpress-backup.log 2>&1
 *
 * Se il backup fallisce il comando esce con errore e, se BACKUP_AVVISI_EMAIL è
 * compilato, manda un'email di avviso. Copiare i file .wpbak anche FUORI dal
 * server: un backup che sta solo sullo stesso disco non protegge da un guasto.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/src/bootstrap.php';

$mb = static fn (int $byte): string => number_format($byte / 1048576, 2, ',', '.') . ' MB';
try {
    if (in_array('--elenco', $argv, true)) {
        foreach (Backup::elenco() as $b) {
            echo $b['creato_il'] . ' UTC  ' . str_pad($mb((int) $b['dimensione']), 12, ' ', STR_PAD_LEFT) . '  ' . $b['percorso'] . PHP_EOL;
        }
        exit(0);
    }
    $esito = Backup::crea();
    echo date('c') . " Backup creato e controllato: {$esito['percorso']} ({$mb((int) $esito['dimensione'])}, {$esito['tabelle']} tabelle, {$esito['file']} file)."
        . ($esito['vecchi_eliminati'] > 0 ? " Backup vecchi eliminati: {$esito['vecchi_eliminati']}." : '') . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, date('c') . ' BACKUP FALLITO: ' . $e->getMessage() . PHP_EOL);
    $avvisi = Config::get('BACKUP_AVVISI_EMAIL');
    if ($avvisi !== '') {
        Mailer::invia($avvisi, 'ATTENZIONE: backup non riuscito', "Il backup automatico del " . date('d/m/Y H:i') . " non è riuscito.\n\nMotivo: " . $e->getMessage() . "\n\nFinché non viene risolto non ci sono copie aggiornate dei dati.");
    }
    exit(1);
}
