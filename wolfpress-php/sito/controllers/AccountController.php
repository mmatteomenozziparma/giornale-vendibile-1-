<?php
/**
 * Area dei lettori: registrazione, accesso, conferma dell'email,
 * password dimenticata e riepilogo di iscrizioni, abbonamenti e donazioni.
 */
declare(strict_types=1);

final class AccountController extends SitoController
{
    protected string $voce = 'account';

    /** login.php: modulo di accesso (chi è già collegato va al proprio account). */
    public function accedi(): void
    {
        if (Auth::utente() !== null) {
            $this->vai('account');
        }
        $this->ricordaRitorno();
        $this->vista('login', ['titolo' => 'Accedi · ' . config('nome'), 'social' => Social::attivi()]);
    }

    /** account.php: riepilogo dell'account collegato. */
    public function index(): void
    {
        $utente = Auth::utente();
        if ($utente === null) {
            $this->vai('account/accedi');
        }
        $lettore = $utente['ruolo'] === 'user';
        $id = $utente['profilo_id'];
        $this->vista('account', [
            'titolo' => 'Il tuo account · ' . config('nome'),
            'lettore' => $lettore,
            'mesiNewsletter' => Privacy::giorni('PRIVACY_NEWSLETTER_MESI', 24),
            'mesiInattivita' => Privacy::giorni('PRIVACY_INATTIVITA_MESI', 24),
            'eventi' => Evento::partecipazioni(),
            'social' => $lettore ? Social::attivi() : [],
            'collegati' => $lettore ? Social::collegati($utente['id']) : [],
            'senzaPassword' => (Account::corrente()['password_hash'] ?? null) === null,
            'iscrizioni' => !$lettore ? [] : Database::righe(
                "SELECT i.id, i.newsletter, COALESCE(j.nome, TRIM(CONCAT(g.nome, ' ', g.cognome))) AS nome, j.slug AS testata, p.slug AS politico
                 FROM iscrizioni i LEFT JOIN giornali j ON j.id = i.giornale_id
                 LEFT JOIN politici p ON p.id = i.politico_id LEFT JOIN generalita g ON g.id = p.generalita_id
                 WHERE i.user_id = ? ORDER BY i.creato_il DESC",
                [$id]
            ),
            'abbonamenti' => !$lettore ? [] : Database::righe(
                "SELECT j.nome, a.piano, a.importo_centesimi, a.stato, a.scade_il FROM abbonamenti a JOIN giornali j ON j.id = a.giornale_id
                 WHERE a.user_id = ? AND a.stato <> 'in_attesa' ORDER BY a.creato_il DESC",
                [$id]
            ),
            'donazioni' => !$lettore ? [] : Database::righe(
                "SELECT COALESCE(j.nome, TRIM(CONCAT(g.nome, ' ', g.cognome))) AS nome, d.importo_centesimi, d.pagata_il
                 FROM donazioni d LEFT JOIN giornali j ON j.id = d.giornale_id
                 LEFT JOIN politici p ON p.id = d.politico_id LEFT JOIN generalita g ON g.id = p.generalita_id
                 WHERE d.user_id = ? AND d.stato = 'pagata' ORDER BY d.pagata_il DESC",
                [$id]
            ),
        ]);
    }

    public function entra(): void
    {
        $this->soloPost();
        $torna = $this->leggiRitorno();
        $errore = Accesso::entra();
        if ($errore !== '') {
            $this->avviso($errore, 'errore');
            if ($torna !== '') {
                $_SESSION['torna'] = $torna;      // sbagliando la password non si perde la strada del ritorno
            }
        }
        $this->vaiDopoAccesso($torna);
    }

    public function registrati(): void
    {
        $this->vista('registrazione', ['titolo' => 'Registrati · ' . config('nome'), 'social' => Social::attivi()]);
    }

    public function registra(): void
    {
        $this->soloPost();
        // Dal sito ci si registra solo come lettori.
        $errore = Accesso::registra('user');
        if ($errore !== '') {
            $this->avviso($errore, 'errore');
            $this->vai('account/registrati');
        }
        $this->avviso('Controlla la tua casella di posta: ti abbiamo inviato un\'email per confermare l\'indirizzo.');
        $this->vai('account');
    }

    /** Link cliccato dall'email di registrazione. */
    public function verifica(): void
    {
        [$errore] = Accesso::verifica($this->parametro('token', 64));
        $this->avviso($errore !== '' ? $errore : 'Indirizzo confermato: ora puoi accedere.', $errore !== '' ? 'errore' : 'ok');
        $this->vai('account');
    }

    public function password(): void
    {
        $this->vista('password', ['titolo' => 'Password dimenticata · ' . config('nome'), 'token' => '']);
    }

    public function richiesta(): void
    {
        $this->soloPost();
        $errore = Accesso::richiediReset();
        $this->avviso($errore !== '' ? $errore : 'Se l\'indirizzo è registrato riceverai un\'email con il link per scegliere una nuova password.', $errore !== '' ? 'errore' : 'ok');
        $this->vai('account');
    }

    public function nuovaPassword(): void
    {
        $token = $this->parametro('token', 64);
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            $this->avviso('Link non valido o scaduto.', 'errore');
            $this->vai('account/password');
        }
        $this->vista('password', ['titolo' => 'Nuova password · ' . config('nome'), 'token' => $token]);
    }

    public function salvaPassword(): void
    {
        $this->soloPost();
        $errore = Accesso::nuovaPassword();
        if ($errore !== '') {
            $this->avviso($errore, 'errore');
            $token = $this->campo('token', 64);
            $valido = preg_match('/^[a-f0-9]{64}$/', $token) === 1;
            $this->vai($valido ? 'account/nuova-password' : 'account/password', $valido ? ['token' => $token] : []);
        }
        $this->avviso('Password salvata: ora puoi accedere.');
        $this->vai('account');
    }

    /** Scarica un file JSON con tutti i dati personali dell'account collegato. */
    public function scaricaDati(): void
    {
        $this->soloPost();
        try {
            $dati = Privacy::esporta(Account::richiedi());
        } catch (ErroreApi $errore) {
            $this->avviso($errore->getMessage(), 'errore');
            $this->vai('account');
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="i-miei-dati-' . date('Y-m-d') . '.json"');
        echo json_encode($dati, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /** Accende (consenso con data) o spegne la newsletter di un'iscrizione. */
    public function newsletter(): void
    {
        $this->soloPost();
        $attiva = $this->campo('attiva', 1) === '1';
        try {
            Privacy::newsletter(Account::richiedi(), (int) $this->campo('iscrizione', 20), $attiva);
            $this->avviso($attiva ? 'Newsletter attivata: puoi revocare il consenso da qui in ogni momento.' : 'Newsletter disattivata.');
        } catch (ErroreApi $errore) {
            $this->avviso($errore->getMessage(), 'errore');
        }
        $this->vai('account', [], 'iscrizioni');
    }

    /** Cancella l'account collegato, dopo conferma con la password. */
    public function elimina(): void
    {
        $this->soloPost();
        if ($this->campo('conferma', 1) !== '1') {
            $this->avviso('Per cancellare l\'account spunta la casella di conferma.', 'errore');
            $this->vai('account', [], 'privacy');
        }
        try {
            Privacy::eliminaMio(Account::richiedi(), (string) ($_POST['password'] ?? ''));
        } catch (ErroreApi $errore) {
            $this->avviso($errore->getMessage(), 'errore');
            $this->vai('account', [], 'privacy');
        }
        Auth::esci();
        Auth::avviaSessione();
        $this->avviso('Il tuo account è stato cancellato. Ti abbiamo inviato un\'email di conferma.');
        $this->vai('account/accedi');
    }

    public function esci(): void
    {
        $this->soloPost();
        Auth::esci();
        $this->vai();
    }
}
