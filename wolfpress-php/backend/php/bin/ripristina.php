<?php
/**
 * Ripristina database e file da un backup. ATTENZIONE: sostituisce i dati attuali.
 *
 * Uso:    php bin/ripristina.php FILE.wpbak --verifica   controlla il backup senza toccare nulla
 *         php bin/ripristina.php FILE.wpbak              ripristina (chiede conferma)
 *         php bin/ripristina.php FILE.wpbak --si         ripristina senza chiedere (per le prove automatiche)
 *
 * Servono, nel file .env, la stessa CHIAVE_BACKUP usata per creare il backup e
 * un utente del database che possa creare e cancellare tabelle (DB_ADMIN_UTENTE).
 * Le altre chiavi (CHIAVE_CIFRATURA, CHIAVE_INDICE, PEPE_PASSWORD) devono essere
 * quelle di allora, altrimenti email e password ripristinate non sono utilizzabili.
 *
 * Provare il ripristino almeno ogni tre mesi su un server di prova.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/src/bootstrap.php';

$file = $argv[1] ?? '';
if ($file === '' || str_starts_with($file, '--')) {
    fwrite(STDERR, "Uso: php bin/ripristina.php FILE.wpbak [--verifica | --si]\n");
    exit(1);
}
try {
    $manifest = Backup::verifica($file);
    echo "Backup integro: creato il {$manifest['creato_il']}, database «{$manifest['database']}», {$manifest['tabelle']} tabelle, {$manifest['file']} file.\n";
    if (in_array('--verifica', $argv, true)) {
        exit(0);
    }
    if (!in_array('--si', $argv, true)) {
        fwrite(STDERR, 'Il database «' . Config::get('DB_NOME', 'wolfpress') . "» verrà SOSTITUITO con questo backup. Scrivi RIPRISTINA per confermare: ");
        if (trim((string) fgets(STDIN)) !== 'RIPRISTINA') {
            fwrite(STDERR, "Annullato: non è stato modificato nulla.\n");
            exit(1);
        }
    }
    Backup::ripristina($file);
    echo "Ripristino completato.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'RIPRISTINO NON RIUSCITO: ' . $e->getMessage() . "\n");
    exit(1);
}
