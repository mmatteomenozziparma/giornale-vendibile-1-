<?php
/**
 * Accesso e registrazione dei lettori con un account esterno:
 * Google, Microsoft, Apple (OpenID Connect) e Facebook, GitHub, X, LinkedIn,
 * WordPress.com, Disqus (OAuth 2: i dati si leggono con il token di accesso).
 *
 * Come funziona, in breve:
 *  1. avvia() manda il browser dal fornitore con un codice «state» casuale, legato alla sessione;
 *  2. il fornitore riporta il browser su sito/social.php con un codice monouso;
 *  3. ritorno() scambia quel codice, da server a server su TLS, con i dati della persona.
 *
 * Regole di sicurezza:
 *  - «state» monouso e a scadenza (contro le richieste falsificate), «nonce» nel token, PKCE dove previsto;
 *  - del token si controllano emittente, destinatario, scadenza e nonce. Il token arriva direttamente
 *    dal fornitore su una connessione TLS verificata, quindi non passa mai dal browser;
 *  - un account già esistente viene collegato SOLO se il fornitore garantisce che l'email è verificata
 *    (Google, Apple, Microsoft personali, GitHub, LinkedIn, WordPress.com);
 *    altrimenti chiunque potrebbe entrare nell'account di un altro dichiarando la sua email;
 *  - si entra così solo come lettori: editori, giornalisti, politici e tecnici usano email e password.
 *
 * Un fornitore compare tra i pulsanti solo se le sue chiavi sono nel file .env.
 */
declare(strict_types=1);

final class Social
{
    /** Tenant degli account Microsoft personali: per questi l'email è sempre verificata. */
    private const MICROSOFT_PERSONALI = '9188040d-6c67-4c5b-b112-36a304b66dad';

    private const FORNITORI = [
        'google' => [
            'nome' => 'Google',
            'autorizza' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'token' => 'https://oauth2.googleapis.com/token',
            'emittente' => 'https://accounts.google.com',
            'ambiti' => 'openid email profile',
            'pkce' => true,
        ],
        'microsoft' => [
            'nome' => 'Microsoft',
            'autorizza' => 'https://login.microsoftonline.com/common/oauth2/v2.0/authorize',
            'token' => 'https://login.microsoftonline.com/common/oauth2/v2.0/token',
            'emittente' => 'https://login.microsoftonline.com/{tid}/v2.0',
            'ambiti' => 'openid email profile',
            'pkce' => true,
        ],
        'apple' => [
            'nome' => 'Apple',
            'autorizza' => 'https://appleid.apple.com/auth/authorize',
            'token' => 'https://appleid.apple.com/auth/token',
            'emittente' => 'https://appleid.apple.com',
            'ambiti' => 'openid email name',
            'pkce' => false,
            // Apple, quando si chiedono nome ed email, risponde con un POST verso il sito.
            'extra' => ['response_mode' => 'form_post'],
        ],
        'facebook' => [
            'nome' => 'Facebook',
            'autorizza' => 'https://www.facebook.com/dialog/oauth',
            'token' => 'https://graph.facebook.com/oauth/access_token',
            'profilo' => 'https://graph.facebook.com/me',
            'ambiti' => 'email public_profile',
            'pkce' => false,
        ],
        'github' => [
            'nome' => 'GitHub',
            'autorizza' => 'https://github.com/login/oauth/authorize',
            'token' => 'https://github.com/login/oauth/access_token',
            'profilo' => 'https://api.github.com/user',
            'email' => 'https://api.github.com/user/emails',
            'ambiti' => 'read:user user:email',
            'pkce' => false,
        ],
        'x' => [
            'nome' => 'X',
            'autorizza' => 'https://x.com/i/oauth2/authorize',
            'token' => 'https://api.x.com/2/oauth2/token',
            'profilo' => 'https://api.x.com/2/users/me',
            'ambiti' => 'users.read tweet.read',
            'pkce' => true,
            'basic' => true,            // X vuole le chiavi nell'intestazione Authorization, non nel corpo
        ],
        'linkedin' => [
            'nome' => 'LinkedIn',
            'autorizza' => 'https://www.linkedin.com/oauth/v2/authorization',
            'token' => 'https://www.linkedin.com/oauth/v2/accessToken',
            'profilo' => 'https://api.linkedin.com/v2/userinfo',
            'ambiti' => 'openid profile email',
            'pkce' => false,
        ],
        'wordpress' => [
            'nome' => 'WordPress.com',
            'autorizza' => 'https://public-api.wordpress.com/oauth2/authorize',
            'token' => 'https://public-api.wordpress.com/oauth2/token',
            'profilo' => 'https://public-api.wordpress.com/rest/v1.1/me',
            'ambiti' => 'auth',
            'pkce' => false,
        ],
        'disqus' => [
            'nome' => 'Disqus',
            'autorizza' => 'https://disqus.com/api/oauth/2.0/authorize/',
            'token' => 'https://disqus.com/api/oauth/2.0/access_token/',
            'profilo' => 'https://disqus.com/api/3.0/users/details.json',
            'ambiti' => 'read,email',
            'pkce' => false,
        ],
    ];

    // ------------------------------------------------------------
    // Configurazione
    // ------------------------------------------------------------

    /** Fornitore con gli indirizzi da usare, oppure null se non esiste o non è configurato. */
    private static function fornitore(string $slug): ?array
    {
        $f = self::FORNITORI[$slug] ?? null;
        if ($f === null || Config::get('SITO_URL') === '') {
            return null;
        }
        $maiuscolo = strtoupper($slug);
        $f['id'] = Config::get("SOCIAL_{$maiuscolo}_ID");
        $configurato = $slug === 'apple'
            ? Config::get('SOCIAL_APPLE_TEAM') !== '' && Config::get('SOCIAL_APPLE_CHIAVE_ID') !== '' && Config::get('SOCIAL_APPLE_CHIAVE_FILE') !== ''
            : Config::get("SOCIAL_{$maiuscolo}_SEGRETO") !== '';
        if ($f['id'] === '' || !$configurato) {
            return null;
        }
        // Solo fuori dalla produzione: un finto fornitore per le prove automatiche.
        $prova = Config::produzione() ? '' : rtrim(Config::get('SOCIAL_BASE_PROVA'), '/');
        if ($prova !== '') {
            $f['autorizza'] = "$prova/$slug/autorizza";
            $f['token'] = "$prova/$slug/token";
            if (isset($f['profilo'])) {
                $f['profilo'] = "$prova/$slug/profilo";
                if (isset($f['email'])) {
                    $f['email'] = "$prova/$slug/email";
                }
            } else {
                $f['emittente'] = "$prova/$slug";
            }
        }
        return $f;
    }

    /** Fornitori configurati: ['google' => 'Google', ...]. */
    public static function attivi(): array
    {
        $attivi = [];
        foreach (self::FORNITORI as $slug => $f) {
            if (self::fornitore($slug) !== null) {
                $attivi[$slug] = $f['nome'];
            }
        }
        return $attivi;
    }

    public static function nome(string $slug): string
    {
        return self::FORNITORI[$slug]['nome'] ?? $slug;
    }

    /** Indirizzo a cui il fornitore riporta il browser: va registrato tale e quale nella sua console. */
    public static function indirizzoRitorno(): string
    {
        return rtrim(Config::get('SITO_URL'), '/') . '/social.php';
    }

    // ------------------------------------------------------------
    // 1. Partenza verso il fornitore
    // ------------------------------------------------------------

    /** Prepara la richiesta e restituisce l'indirizzo del fornitore a cui mandare il browser. */
    public static function avvia(string $slug): string
    {
        $f = self::fornitore($slug);
        if ($f === null) {
            throw new ErroreApi('Questo metodo di accesso non è disponibile.', 404);
        }
        Account::limita('social', 30, 15);
        Account::segna('social');

        $verificatore = self::base64url(random_bytes(48));
        $_SESSION['social'] = [
            'fornitore' => $slug,
            'state' => bin2hex(random_bytes(24)),
            'nonce' => bin2hex(random_bytes(16)),
            'verificatore' => $verificatore,
            'scade' => time() + 600,
        ];
        $parametri = [
            'response_type' => 'code',
            'client_id' => $f['id'],
            'redirect_uri' => self::indirizzoRitorno(),
            'scope' => $f['ambiti'],
            'state' => $_SESSION['social']['state'],
        ] + ($f['extra'] ?? []);
        if (!isset($f['profilo'])) {
            $parametri['nonce'] = $_SESSION['social']['nonce'];
        }
        if ($f['pkce']) {
            $parametri['code_challenge'] = self::base64url(hash('sha256', $verificatore, true));
            $parametri['code_challenge_method'] = 'S256';
        }
        return $f['autorizza'] . '?' . http_build_query($parametri);
    }

    // ------------------------------------------------------------
    // 2. Ritorno dal fornitore
    // ------------------------------------------------------------

    /**
     * Conclude l'accesso. $collegato è l'account già in sessione (per aggiungergli questo metodo), oppure null.
     * Restituisce ['esito' => 'entrato' | 'collegato' | 'da_verificare', 'fornitore' => nome].
     */
    public static function ritorno(string $state, string $codice, ?array $collegato = null): array
    {
        $attesa = $_SESSION['social'] ?? null;
        unset($_SESSION['social']);                     // monouso, comunque vada
        if (!is_array($attesa) || $attesa['scade'] < time() || $state === '' || !hash_equals($attesa['state'], $state)) {
            throw new ErroreApi('La richiesta di accesso è scaduta o non è partita da questo sito: riprova.', 400);
        }
        $f = self::fornitore($attesa['fornitore']);
        if ($f === null || $codice === '') {
            throw new ErroreApi('Accesso non completato: riprova.', 400);
        }
        Account::limita('social', 30, 15);

        $persona = self::persona($attesa['fornitore'], $f, $codice, $attesa);
        $nome = self::FORNITORI[$attesa['fornitore']]['nome'];
        $esito = Database::transazione(static fn (): array => self::collega($attesa['fornitore'], $nome, $persona, $collegato));

        if ($esito['esito'] === 'da_verificare') {
            Mailer::verifica($persona['email'], $esito['account']['nome'], $esito['token'], 'user');
        } elseif ($esito['esito'] === 'entrato') {
            Account::apriSessione($esito['account']);
        } elseif ($esito['esito'] === 'serve_email') {
            // Il fornitore (per esempio X) non comunica l'email: la si chiede in una pagina a parte.
            $_SESSION['social_attesa'] = ['fornitore' => $attesa['fornitore'], 'scade' => time() + 900] + $persona;
        }
        return ['esito' => $esito['esito'], 'fornitore' => $nome];
    }

    /** Fornitore in attesa dell'email (dopo un esito "serve_email"), oppure '' se non c'è o è scaduto. */
    public static function inAttesaDiEmail(): string
    {
        $attesa = $_SESSION['social_attesa'] ?? null;
        return is_array($attesa) && $attesa['scade'] >= time() ? self::nome($attesa['fornitore']) : '';
    }

    /**
     * Completa la registrazione di chi è arrivato da un fornitore che non comunica l'email:
     * l'indirizzo scritto dalla persona va confermato con il solito link, come in ogni registrazione.
     */
    public static function completa(string $email, bool $privacy): void
    {
        $attesa = $_SESSION['social_attesa'] ?? null;
        if (!is_array($attesa) || $attesa['scade'] < time()) {
            unset($_SESSION['social_attesa']);
            throw new ErroreApi('La richiesta è scaduta: ripeti l\'accesso.', 400);
        }
        Account::limita('registrazione', 10, 60);
        Account::segna('registrazione');
        $email = Cifratura::normalizzaEmail($email);
        if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new ErroreApi('Indirizzo email non valido.', 422);
        }
        if (!$privacy) {
            throw new ErroreApi('Per registrarsi occorre accettare l\'informativa sulla privacy.', 422);
        }
        $nome = self::nome($attesa['fornitore']);
        $persona = ['email' => $email, 'verificata' => false] + $attesa;
        try {
            $esito = Database::transazione(static function () use ($attesa, $persona, $nome): array {
                if (Database::valore('SELECT 1 FROM generalita WHERE email_hash = ?', [Cifratura::indiceEmail($persona['email'])]) !== null) {
                    throw new ErroreApi("Esiste già un account con questa email: accedi con la password, poi collega $nome dalla pagina del tuo account.", 409);
                }
                return self::creaLettore($attesa['fornitore'], $persona);
            });
        } catch (PDOException $e) {
            if (Database::doppione($e)) {
                throw new ErroreApi('Accesso non completato: ripeti l\'accesso.', 409);
            }
            throw $e;
        }
        unset($_SESSION['social_attesa']);
        Mailer::verifica($email, $esito['account']['nome'], $esito['token'], 'user');
    }

    /** Scambia il codice con i dati della persona: ['soggetto', 'email', 'verificata', 'nome', 'cognome']. */
    private static function persona(string $slug, array $f, string $codice, array $attesa): array
    {
        $segreto = $slug === 'apple' ? self::segretoApple($f['id']) : Config::get('SOCIAL_' . strtoupper($slug) . '_SEGRETO');
        $richiesta = [
            'grant_type' => 'authorization_code',
            'code' => $codice,
            'redirect_uri' => self::indirizzoRitorno(),
            'client_id' => $f['id'],
        ];
        if ($f['pkce']) {
            $richiesta['code_verifier'] = $attesa['verificatore'];
        }
        if ($f['basic'] ?? false) {
            $token = self::chiama($f['token'], $richiesta, '', 'Basic ' . base64_encode(rawurlencode($f['id']) . ':' . rawurlencode($segreto)));
        } else {
            $token = self::chiama($f['token'], $richiesta + ['client_secret' => $segreto]);
        }

        if (isset($f['profilo'])) {
            // I dati si leggono con il token di accesso; ogni fornitore li chiama a modo suo.
            $accesso = $token['access_token'] ?? '';
            if (!is_string($accesso) || $accesso === '') {
                throw new ErroreApi('Accesso non completato: riprova.', 502);
            }
            $testo = static fn ($valore): string => is_scalar($valore) ? (string) $valore : '';
            switch ($slug) {
                case 'facebook':        // non dichiara se l'email è verificata
                    $p = self::chiama($f['profilo'] . '?' . http_build_query(['fields' => 'id,first_name,last_name,email']), null, $accesso);
                    return self::pulisci($testo($p['id'] ?? ''), $testo($p['email'] ?? ''), false, $testo($p['first_name'] ?? ''), $testo($p['last_name'] ?? ''));
                case 'github':          // l'email principale, con il suo stato, sta in un elenco a parte
                    $p = self::chiama($f['profilo'], null, $accesso);
                    $email = '';
                    $verificata = false;
                    foreach (self::chiama($f['email'], null, $accesso) as $e) {
                        if (is_array($e) && ($e['primary'] ?? false) === true) {
                            $email = $testo($e['email'] ?? '');
                            $verificata = ($e['verified'] ?? false) === true;
                        }
                    }
                    return self::pulisci($testo($p['id'] ?? ''), $email, $verificata, '', '', $testo($p['name'] ?? '') ?: $testo($p['login'] ?? ''));
                case 'x':               // non comunica l'email: verrà chiesta alla persona
                    $p = self::chiama($f['profilo'], null, $accesso)['data'] ?? [];
                    return self::pulisci($testo($p['id'] ?? ''), '', false, '', '', $testo($p['name'] ?? '') ?: $testo($p['username'] ?? ''));
                case 'linkedin':
                    $p = self::chiama($f['profilo'], null, $accesso);
                    return self::pulisci($testo($p['sub'] ?? ''), $testo($p['email'] ?? ''), in_array($p['email_verified'] ?? false, [true, 'true'], true), $testo($p['given_name'] ?? ''), $testo($p['family_name'] ?? ''), $testo($p['name'] ?? ''));
                case 'wordpress':
                    $p = self::chiama($f['profilo'], null, $accesso);
                    return self::pulisci($testo($p['ID'] ?? ''), $testo($p['email'] ?? ''), ($p['email_verified'] ?? false) === true, '', '', $testo($p['display_name'] ?? '') ?: $testo($p['username'] ?? ''));
                default:                // disqus: non dichiara se l'email è verificata
                    $p = self::chiama($f['profilo'] . '?' . http_build_query(['api_key' => $f['id'], 'access_token' => $accesso]), null)['response'] ?? [];
                    return self::pulisci($testo($p['id'] ?? ''), $testo($p['email'] ?? ''), false, '', '', $testo($p['name'] ?? '') ?: $testo($p['username'] ?? ''));
            }
        }

        $parti = explode('.', is_string($token['id_token'] ?? null) ? $token['id_token'] : '');
        $t = count($parti) === 3 ? json_decode((string) base64_decode(strtr($parti[1], '-_', '+/'), true), true) : null;
        if (!is_array($t)) {
            throw new ErroreApi('Accesso non completato: riprova.', 502);
        }
        $emittente = str_replace('{tid}', (string) ($t['tid'] ?? ''), $f['emittente']);
        $destinatari = (array) ($t['aud'] ?? []);
        if (($t['iss'] ?? '') !== $emittente || !in_array($f['id'], $destinatari, true) || (int) ($t['exp'] ?? 0) < time() - 60
            || !hash_equals($attesa['nonce'], (string) ($t['nonce'] ?? ''))) {
            error_log("Social $slug: token rifiutato (emittente, destinatario, scadenza o nonce)");
            throw new ErroreApi('Accesso non completato: riprova.', 502);
        }
        $verificata = match ($slug) {
            // Negli account Microsoft di lavoro o scuola l'email può essere scritta da chi amministra il tenant.
            'microsoft' => ($t['tid'] ?? '') === self::MICROSOFT_PERSONALI || ($t['xms_edov'] ?? false) === true,
            default => in_array($t['email_verified'] ?? false, [true, 'true'], true),
        };
        return self::pulisci((string) ($t['sub'] ?? ''), (string) ($t['email'] ?? ''), $verificata, (string) ($t['given_name'] ?? ''), (string) ($t['family_name'] ?? ''), (string) ($t['name'] ?? ''));
    }

    private static function pulisci(string $soggetto, string $email, bool $verificata, string $nome, string $cognome, string $completo = ''): array
    {
        if ($soggetto === '' || strlen($soggetto) > 255) {
            throw new ErroreApi('Accesso non completato: riprova.', 502);
        }
        $email = Cifratura::normalizzaEmail($email);
        if ($email !== '' && (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false)) {
            $email = '';
        }
        $togli = static fn (string $s): string => mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F<>]+/u', ' ', $s)), 0, 120);
        if ($nome === '' && $completo !== '') {
            [$nome, $cognome] = array_pad(explode(' ', trim($completo), 2), 2, '');
        }
        $nome = $togli($nome);
        return [
            'soggetto' => $soggetto,
            'email' => $email,
            'verificata' => $verificata && $email !== '',
            // Apple comunica il nome solo al primo accesso e solo al browser: in mancanza si usa la parte iniziale dell'email.
            'nome' => $nome !== '' ? $nome : $togli(ucfirst((string) strstr($email, '@', true))),
            'cognome' => $togli($cognome),
        ];
    }

    /** Trova, collega o crea l'account. Dentro una transazione. */
    private static function collega(string $slug, string $nomeFornitore, array $persona, ?array $collegato): array
    {
        $gid = Database::valore('SELECT generalita_id FROM identita_social WHERE fornitore = ? AND soggetto = ? FOR UPDATE', [$slug, $persona['soggetto']]);

        // Chi è già collegato sta aggiungendo questo metodo al proprio account.
        if ($collegato !== null) {
            if ($gid !== null && (int) $gid !== (int) $collegato['id']) {
                throw new ErroreApi("Questo account $nomeFornitore è già collegato a un altro profilo.", 409);
            }
            if ($collegato['tipo'] !== 'user') {
                throw new ErroreApi('L\'accesso con un account esterno è riservato ai lettori.', 403);
            }
            if ($gid === null) {
                Database::inserisci('identita_social', ['generalita_id' => (int) $collegato['id'], 'fornitore' => $slug, 'soggetto' => $persona['soggetto']]);
            }
            return ['esito' => 'collegato'];
        }

        // Identità già nota: si entra con l'account a cui è collegata.
        if ($gid !== null) {
            return ['esito' => 'entrato', 'account' => self::utilizzabile(Database::riga('SELECT * FROM generalita WHERE id = ?', [$gid]))];
        }

        if ($persona['email'] === '') {
            return ['esito' => 'serve_email'];
        }
        $account = Database::riga("SELECT * FROM generalita WHERE email_hash = ? FOR UPDATE", [Cifratura::indiceEmail($persona['email'])]);

        if ($account !== null) {
            if ($account['tipo'] !== 'user') {
                throw new ErroreApi('Per questo indirizzo l\'accesso è con email e password, dal portale.', 403);
            }
            if (!$persona['verificata']) {
                throw new ErroreApi("Esiste già un account con questa email: accedi con la password, poi collega $nomeFornitore dalla pagina del tuo account.", 409);
            }
            if ($account['stato'] === 'da_verificare') {
                // L'indirizzo non era mai stato confermato: la password scelta allora potrebbe non essere
                // di questa persona, quindi si azzera (si può reimpostare da «Password dimenticata»).
                Database::esegui("UPDATE generalita SET stato = 'attivo', email_verificata_il = NOW(), password_hash = NULL WHERE id = ?", [$account['id']]);
                Database::esegui('UPDATE token_email SET usato_il = NOW() WHERE generalita_id = ? AND usato_il IS NULL', [$account['id']]);
                $account = Database::riga('SELECT * FROM generalita WHERE id = ?', [$account['id']]);
            }
            $account = self::utilizzabile($account);
            Database::inserisci('identita_social', ['generalita_id' => (int) $account['id'], 'fornitore' => $slug, 'soggetto' => $persona['soggetto']]);
            return ['esito' => 'entrato', 'account' => $account];
        }

        return self::creaLettore($slug, $persona);
    }

    /** Nuovo lettore, senza password: potrà sceglierne una da «Password dimenticata». Dentro una transazione. */
    private static function creaLettore(string $slug, array $persona): array
    {
        $id = Database::inserisci('generalita', [
            'tipo' => 'user',
            'nome' => $persona['nome'] !== '' ? $persona['nome'] : 'Lettore',
            'cognome' => $persona['cognome'] !== '' ? $persona['cognome'] : null,
            'email_cifrata' => Cifratura::cifra($persona['email']),
            'email_hash' => Cifratura::indiceEmail($persona['email']),
            'stato' => $persona['verificata'] ? 'attivo' : 'da_verificare',
            'email_verificata_il' => $persona['verificata'] ? gmdate('Y-m-d H:i:s') : null,
            'consenso_privacy_il' => gmdate('Y-m-d H:i:s'),
        ]);
        Database::inserisci('user', ['generalita_id' => $id]);
        Database::inserisci('identita_social', ['generalita_id' => $id, 'fornitore' => $slug, 'soggetto' => $persona['soggetto']]);
        $account = Database::riga('SELECT * FROM generalita WHERE id = ?', [$id]);
        if (!$persona['verificata']) {
            // Il fornitore non garantisce l'indirizzo: lo confermiamo noi con il solito link per email.
            return ['esito' => 'da_verificare', 'account' => $account, 'token' => Account::nuovoTokenVerifica($id)];
        }
        return ['esito' => 'entrato', 'account' => $account];
    }

    private static function utilizzabile(?array $account): array
    {
        if ($account === null || $account['tipo'] !== 'user') {
            throw new ErroreApi('L\'accesso con un account esterno è riservato ai lettori.', 403);
        }
        if ($account['stato'] !== 'attivo') {
            throw new ErroreApi($account['stato'] === 'da_verificare'
                ? 'Conferma prima il tuo indirizzo email: controlla la posta.'
                : 'Account sospeso: contatta l\'assistenza.', 403);
        }
        return $account;
    }

    // ------------------------------------------------------------
    // Metodi collegati a un account
    // ------------------------------------------------------------

    /** Metodi collegati: [['fornitore' => 'google', 'nome' => 'Google', 'creato_il' => ...], ...]. */
    public static function collegati(int $generalitaId): array
    {
        return array_map(
            static fn (array $r): array => $r + ['nome' => self::nome($r['fornitore'])],
            Database::righe('SELECT fornitore, creato_il FROM identita_social WHERE generalita_id = ? ORDER BY id', [$generalitaId])
        );
    }

    /** Toglie un metodo. Non si può togliere l'unico modo di entrare. */
    public static function scollega(array $account, string $slug): void
    {
        $altri = (int) Database::valore('SELECT COUNT(*) FROM identita_social WHERE generalita_id = ? AND fornitore <> ?', [$account['id'], $slug]);
        if ($account['password_hash'] === null && $altri === 0) {
            throw new ErroreApi('È il tuo unico modo di accedere: prima scegli una password da «Password dimenticata».', 409);
        }
        Database::esegui('DELETE FROM identita_social WHERE generalita_id = ? AND fornitore = ?', [$account['id'], $slug]);
    }

    // ------------------------------------------------------------
    // Strumenti
    // ------------------------------------------------------------

    private static function base64url(string $dati): string
    {
        return rtrim(strtr(base64_encode($dati), '+/', '-_'), '=');
    }

    /** Chiamata al fornitore con TLS verificato. $campi = null per una lettura (GET) con token di accesso. */
    private static function chiama(string $indirizzo, ?array $campi, string $accesso = '', string $autorizzazione = ''): array
    {
        $autorizzazione = $autorizzazione !== '' ? $autorizzazione : ($accesso !== '' ? 'Bearer ' . $accesso : '');
        $curl = curl_init($indirizzo);
        $opzioni = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            // GitHub rifiuta le richieste senza User-Agent.
            CURLOPT_HTTPHEADER => array_merge(['Accept: application/json', 'User-Agent: accesso-lettori'], $autorizzazione !== '' ? ['Authorization: ' . $autorizzazione] : []),
        ];
        if ($campi !== null) {
            $opzioni[CURLOPT_POST] = true;
            $opzioni[CURLOPT_POSTFIELDS] = http_build_query($campi);
        }
        curl_setopt_array($curl, $opzioni);
        $risposta = curl_exec($curl);
        $stato = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $errore = curl_error($curl);
        curl_close($curl);

        $dati = is_string($risposta) ? json_decode($risposta, true) : null;
        if ($stato < 200 || $stato >= 300 || !is_array($dati)) {
            // Il dettaglio va nel log del server, mai al browser.
            $motivo = is_array($dati) ? (is_string($dati['error'] ?? null) ? $dati['error'] : 'risposta di errore') : $errore;
            error_log('Social ' . parse_url($indirizzo, PHP_URL_HOST) . " → HTTP $stato $motivo");
            throw new ErroreApi('Il servizio di accesso non risponde: riprova tra poco.', 502);
        }
        return $dati;
    }

    /**
     * Apple non usa un segreto fisso: vuole un token firmato (ES256) con la chiave privata .p8
     * scaricata dal portale sviluppatori. Qui se ne crea uno valido cinque minuti.
     */
    private static function segretoApple(string $idServizio): string
    {
        $chiave = @file_get_contents(Config::get('SOCIAL_APPLE_CHIAVE_FILE'));
        $privata = is_string($chiave) ? openssl_pkey_get_private($chiave) : false;
        if ($privata === false) {
            error_log('Social apple: chiave privata non leggibile (SOCIAL_APPLE_CHIAVE_FILE)');
            throw new ErroreApi('Il servizio di accesso non risponde: riprova tra poco.', 502);
        }
        $testa = self::base64url((string) json_encode(['alg' => 'ES256', 'kid' => Config::get('SOCIAL_APPLE_CHIAVE_ID')]));
        $corpo = self::base64url((string) json_encode([
            'iss' => Config::get('SOCIAL_APPLE_TEAM'),
            'iat' => time(),
            'exp' => time() + 300,
            'aud' => 'https://appleid.apple.com',
            'sub' => $idServizio,
        ]));
        if (!openssl_sign("$testa.$corpo", $der, $privata, OPENSSL_ALGO_SHA256)) {
            throw new ErroreApi('Il servizio di accesso non risponde: riprova tra poco.', 502);
        }
        return "$testa.$corpo." . self::base64url(self::firmaGrezza($der));
    }

    /** openssl firma in formato DER; il token vuole i due numeri R e S affiancati, 32 byte ciascuno. */
    private static function firmaGrezza(string $der): string
    {
        $i = 2 + (ord($der[1]) > 127 ? ord($der[1]) & 127 : 0);     // salta l'intestazione della sequenza
        $numeri = '';
        for ($n = 0; $n < 2; $n++) {
            $lunghezza = ord($der[$i + 1]);
            $numero = ltrim(substr($der, $i + 2, $lunghezza), "\0");
            $numeri .= str_pad($numero, 32, "\0", STR_PAD_LEFT);
            $i += 2 + $lunghezza;
        }
        return $numeri;
    }
}
