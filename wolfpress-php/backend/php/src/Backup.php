<?php
/**
 * BACKUP e RIPRISTINO di database e file caricati.
 *
 * Un backup è UN file cifrato (.wpbak) che contiene:
 *   - database.sql   copia completa del database (mysqldump / mariadb-dump)
 *   - atlante/       archivio dei file di Atlante Civico (già cifrati)
 *   - loghi/         loghi delle testate
 *   - manifest.json  data, nome del database, impronta della copia
 *
 * Il file è cifrato con CHIAVE_BACKUP (diversa dalle altre chiavi): chi trova
 * un backup senza la chiave non può leggerlo. Nel backup NON ci sono il file
 * .env e le chiavi: vanno conservati a parte, in un posto sicuro, altrimenti
 * il backup è inutilizzabile e le email nel database illeggibili.
 *
 * Uso: bin/backup.php (ogni notte, da cron) e bin/ripristina.php.
 */
declare(strict_types=1);

final class Backup
{
    private const FIRMA = "WPBAK1\n";
    private const BLOCCO = 65536;

    private static function chiave(): string
    {
        $chiave = base64_decode(Config::obbligatorio('CHIAVE_BACKUP'), true);
        if ($chiave === false || strlen($chiave) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES) {
            throw new RuntimeException('CHIAVE_BACKUP non valida: generarla con bin/genera-chiavi.php');
        }
        return $chiave;
    }

    public static function cartella(): string
    {
        $cartella = Config::get('BACKUP_CARTELLA', RADICE . '/storage/backup');
        if (!is_dir($cartella) && !@mkdir($cartella, 0700, true)) {
            throw new RuntimeException("La cartella dei backup non è scrivibile: $cartella");
        }
        return rtrim($cartella, '/');
    }

    /** Cartelle di file da salvare insieme al database: [nome nel backup => percorso]. */
    private static function cartelleFile(): array
    {
        return ['atlante' => RADICE . '/storage/atlante', 'loghi' => dirname(RADICE, 2) . '/storage', 'copertine' => dirname(RADICE, 2) . '/storage/copertine'];
    }

    private static function temporanea(): string
    {
        $cartella = RADICE . '/storage/tmp-' . bin2hex(random_bytes(8));
        if (!@mkdir($cartella, 0700, true)) {
            throw new RuntimeException('Impossibile creare la cartella temporanea in storage/.');
        }
        return $cartella;
    }

    private static function svuota(string $cartella): void
    {
        if (!is_dir($cartella)) {
            return;
        }
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($cartella, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $voce) {
            $voce->isDir() ? @rmdir($voce->getPathname()) : @unlink($voce->getPathname());
        }
        @rmdir($cartella);
    }

    /** Primo programma disponibile tra quelli indicati (es. mariadb-dump oppure mysqldump). */
    private static function programma(array $nomi): string
    {
        foreach ($nomi as $nome) {
            $percorso = trim((string) shell_exec('command -v ' . escapeshellarg($nome) . ' 2>/dev/null'));
            if ($percorso !== '') {
                return $percorso;
            }
        }
        throw new RuntimeException('Programma non trovato: installare ' . implode(' oppure ', $nomi) . '.');
    }

    /** Esegue un programma del database. La password passa dall'ambiente, mai dalla riga di comando. */
    private static function esegui(array $comando, string $password, ?string $ingresso, ?string $uscita): void
    {
        $processo = proc_open(
            $comando,
            [0 => $ingresso !== null ? ['file', $ingresso, 'r'] : ['file', '/dev/null', 'r'], 1 => $uscita !== null ? ['file', $uscita, 'w'] : ['pipe', 'w'], 2 => ['pipe', 'w']],
            $tubi,
            null,
            ['MYSQL_PWD' => $password, 'PATH' => (string) getenv('PATH')]
        );
        if (!is_resource($processo)) {
            throw new RuntimeException('Impossibile avviare ' . basename($comando[0]));
        }
        $errori = stream_get_contents($tubi[2]);
        foreach ($tubi as $tubo) {
            fclose($tubo);
        }
        if (proc_close($processo) !== 0) {
            throw new RuntimeException(basename($comando[0]) . ' non riuscito: ' . trim((string) $errori));
        }
    }

    private static function connessione(string $utente): array
    {
        return ['--host=' . Config::get('DB_HOST', '127.0.0.1'), '--port=' . Config::get('DB_PORTA', '3306'), '--user=' . $utente, '--default-character-set=utf8mb4'];
    }

    // ------------------------------------------------------------
    // Cifratura a blocchi (file anche molto grandi senza tenerli in memoria)
    // ------------------------------------------------------------

    private static function cifra(string $origine, string $destinazione): void
    {
        [$stato, $intestazione] = sodium_crypto_secretstream_xchacha20poly1305_init_push(self::chiave());
        $in = fopen($origine, 'rb');
        $out = fopen($destinazione, 'wb');
        fwrite($out, self::FIRMA . $intestazione);
        do {
            $blocco = (string) fread($in, self::BLOCCO);
            $ultimo = feof($in);
            $cifrato = sodium_crypto_secretstream_xchacha20poly1305_push($stato, $blocco, '', $ultimo ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE);
            fwrite($out, pack('N', strlen($cifrato)) . $cifrato);
        } while (!$ultimo);
        fclose($in);
        fclose($out);
        @chmod($destinazione, 0600);
    }

    /** Decifra un backup. Se il file è stato alterato, troncato o la chiave è sbagliata, si ferma. */
    private static function decifra(string $origine, string $destinazione): void
    {
        $in = fopen($origine, 'rb');
        if ($in === false || fread($in, strlen(self::FIRMA)) !== self::FIRMA) {
            throw new RuntimeException('Il file non è un backup di questa piattaforma.');
        }
        $stato = sodium_crypto_secretstream_xchacha20poly1305_init_pull((string) fread($in, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES), self::chiave());
        $out = fopen($destinazione, 'wb');
        $finito = false;
        while (!$finito) {
            $lunghezza = fread($in, 4);
            if ($lunghezza === false || strlen($lunghezza) !== 4) {
                throw new RuntimeException('Backup incompleto: il file è troncato.');
            }
            $esito = sodium_crypto_secretstream_xchacha20poly1305_pull($stato, (string) fread($in, unpack('N', $lunghezza)[1]));
            if ($esito === false) {
                throw new RuntimeException('Backup non leggibile: chiave errata oppure file alterato.');
            }
            fwrite($out, $esito[0]);
            $finito = $esito[1] === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL;
        }
        fclose($in);
        fclose($out);
    }

    // ------------------------------------------------------------
    // Operazioni
    // ------------------------------------------------------------

    /** Crea un backup, lo rilegge per controllarlo e cancella quelli più vecchi di BACKUP_GIORNI. Restituisce il manifest. */
    public static function crea(): array
    {
        $tmp = self::temporanea();
        try {
            $utente = Config::get('DB_BACKUP_UTENTE', Config::obbligatorio('DB_UTENTE'));
            $password = Config::get('DB_BACKUP_UTENTE') !== '' ? Config::get('DB_BACKUP_PASSWORD') : Config::get('DB_PASSWORD');
            $database = Config::get('DB_NOME', 'wolfpress');
            self::esegui(
                [self::programma(['mariadb-dump', 'mysqldump']), ...self::connessione($utente), '--single-transaction', '--skip-lock-tables', '--no-tablespaces', '--hex-blob', $database],
                $password,
                null,
                "$tmp/database.sql"
            );
            if (filesize("$tmp/database.sql") < 1000) {
                throw new RuntimeException('La copia del database è vuota.');
            }

            $manifest = [
                'creato_il' => gmdate('c'),
                'database' => $database,
                'tabelle' => (int) Database::valore('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?', [$database]),
                'sha256_database' => hash_file('sha256', "$tmp/database.sql"),
                'file' => 0,
            ];
            $tar = new PharData("$tmp/backup.tar");
            $tar->addFile("$tmp/database.sql", 'database.sql');
            foreach (self::cartelleFile() as $nome => $cartella) {
                foreach (glob($cartella . '/*.{bin,jpg,png,webp}', GLOB_BRACE) ?: [] as $file) {
                    $tar->addFile($file, $nome . '/' . basename($file));
                    $manifest['file']++;
                }
            }
            $tar->addFromString('manifest.json', (string) json_encode($manifest, JSON_PRETTY_PRINT));
            unset($tar);

            $nome = 'wolfpress-' . gmdate('Ymd-His') . '.wpbak';
            $destinazione = self::cartella() . '/' . $nome;
            self::cifra("$tmp/backup.tar", $destinazione);

            // Un backup che non si riesce a rileggere non è un backup: lo si controlla subito.
            self::decifra($destinazione, "$tmp/controllo.tar");
            if (hash_file('sha256', "$tmp/controllo.tar") !== hash_file('sha256', "$tmp/backup.tar")) {
                @unlink($destinazione);
                throw new RuntimeException('Il backup appena creato non supera il controllo.');
            }

            $giorni = Privacy::giorni('BACKUP_GIORNI', 30);
            $eliminati = 0;
            foreach (glob(self::cartella() . '/wolfpress-*.wpbak') ?: [] as $vecchio) {
                if (filemtime($vecchio) < time() - $giorni * 86400 && @unlink($vecchio)) {
                    $eliminati++;
                }
            }
            Privacy::registra(null, 'backup', 'automatica', $nome);
            return $manifest + ['percorso' => $destinazione, 'dimensione' => filesize($destinazione), 'vecchi_eliminati' => $eliminati];
        } finally {
            self::svuota($tmp);
        }
    }

    /** Apre un backup e ne controlla l'integrità senza toccare nulla. Restituisce il manifest. */
    public static function verifica(string $file): array
    {
        $tmp = self::temporanea();
        try {
            return self::apri($file, $tmp);
        } finally {
            self::svuota($tmp);
        }
    }

    private static function apri(string $file, string $tmp): array
    {
        if (!is_file($file)) {
            throw new RuntimeException("File non trovato: $file");
        }
        self::decifra($file, "$tmp/backup.tar");
        (new PharData("$tmp/backup.tar"))->extractTo("$tmp/contenuto", null, true);
        $manifest = json_decode((string) @file_get_contents("$tmp/contenuto/manifest.json"), true);
        if (!is_array($manifest) || !is_file("$tmp/contenuto/database.sql") || hash_file('sha256', "$tmp/contenuto/database.sql") !== ($manifest['sha256_database'] ?? '')) {
            throw new RuntimeException('Il contenuto del backup non corrisponde al suo manifest.');
        }
        return $manifest;
    }

    /**
     * Ripristina database e file da un backup. SOSTITUISCE i dati attuali.
     * Serve un utente del database che possa creare e cancellare tabelle (DB_ADMIN_UTENTE).
     */
    public static function ripristina(string $file): array
    {
        $tmp = self::temporanea();
        try {
            $manifest = self::apri($file, $tmp);
            $utente = Config::get('DB_ADMIN_UTENTE', Config::obbligatorio('DB_UTENTE'));
            $password = Config::get('DB_ADMIN_UTENTE') !== '' ? Config::get('DB_ADMIN_PASSWORD') : Config::get('DB_PASSWORD');
            self::esegui(
                [self::programma(['mariadb', 'mysql']), ...self::connessione($utente), Config::get('DB_NOME', 'wolfpress')],
                $password,
                "$tmp/contenuto/database.sql",
                null
            );
            // I file attuali non si cancellano: vengono messi da parte con la data, poi si copiano quelli del backup.
            foreach (self::cartelleFile() as $nome => $cartella) {
                $salvati = glob("$tmp/contenuto/$nome/*.{bin,jpg,png,webp}", GLOB_BRACE) ?: [];
                if (!is_dir($cartella) && $salvati !== []) {
                    mkdir($cartella, 0700, true);
                }
                $precedenti = glob($cartella . '/*.{bin,jpg,png,webp}', GLOB_BRACE) ?: [];
                if ($precedenti !== []) {
                    $daParte = $cartella . '/prima-del-ripristino-' . gmdate('Ymd-His');
                    mkdir($daParte, 0700);
                    foreach ($precedenti as $f) {
                        rename($f, $daParte . '/' . basename($f));
                    }
                }
                foreach ($salvati as $f) {
                    copy($f, $cartella . '/' . basename($f));
                    @chmod($cartella . '/' . basename($f), 0600);
                }
            }
            Privacy::registra(null, 'ripristino', 'staff', basename($file));
            return $manifest;
        } finally {
            self::svuota($tmp);
        }
    }

    /** Backup presenti, dal più recente: [percorso, data, dimensione]. */
    public static function elenco(): array
    {
        $file = glob(self::cartella() . '/wolfpress-*.wpbak') ?: [];
        rsort($file);
        return array_map(static fn (string $f): array => ['percorso' => $f, 'creato_il' => gmdate('Y-m-d H:i', (int) filemtime($f)), 'dimensione' => filesize($f)], $file);
    }
}
