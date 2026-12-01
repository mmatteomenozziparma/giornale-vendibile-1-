<?php
/**
 * Accesso e registrazione dei lettori con un account esterno (Google, Microsoft, Apple, Facebook, GitHub, X, LinkedIn, WordPress.com, Disqus).
 * La logica (e i controlli di sicurezza) sono nel backend, classe Social.
 */
declare(strict_types=1);

final class SocialController extends SitoController
{
    protected string $voce = 'account';

    /** social.php?azione=avvia&fornitore=google: manda il browser dal fornitore scelto. */
    public function avvia(): void
    {
        $this->ricordaRitorno();
        try {
            $indirizzo = Social::avvia($this->parametro('fornitore', 20));
        } catch (ErroreApi $errore) {
            $this->avviso($errore->getMessage(), 'errore');
            $this->vai('account/accedi');
        }
        header('Location: ' . $indirizzo, true, 303);
        exit;
    }

    /** social.php: il fornitore riporta qui il browser dopo l'accesso. */
    public function ritorno(): void
    {
        // Apple risponde con un POST che arriva da un altro sito: il browser non vi allega il cookie
        // di sessione. Si ripete quindi la richiesta come normale GET, che il cookie lo porta.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->vai('social/ritorno', array_filter([
                'code' => $this->campo('code', 2000),
                'state' => $this->campo('state', 100),
                'error' => $this->campo('error', 60),
            ]));
        }
        if ($this->parametro('error', 60) !== '') {
            unset($_SESSION['social']);
            $this->avviso('Accesso annullato: non è stato collegato nessun account.', 'errore');
            $this->vai('account/accedi');
        }
        $torna = $this->leggiRitorno();
        try {
            $esito = Social::ritorno($this->parametro('state', 100), $this->parametro('code', 2000), Account::corrente());
        } catch (ErroreApi $errore) {
            $this->avviso($errore->getMessage(), 'errore');
            $this->vai(Auth::utente() !== null ? 'account' : 'account/accedi');
        }
        Auth::aggiorna();
        if ($esito['esito'] === 'serve_email') {
            $this->vai('social/email');
        }
        $this->avviso(match ($esito['esito']) {
            'collegato' => 'Ora puoi accedere anche con ' . $esito['fornitore'] . '.',
            'da_verificare' => 'Ci siamo quasi: ti abbiamo inviato un\'email per confermare l\'indirizzo. L\'account si attiva dal link che contiene.',
            default => 'Accesso effettuato con ' . $esito['fornitore'] . '.',
        });
        $this->vaiDopoAccesso($esito['esito'] === 'entrato' ? $torna : '');
    }

    /** social-email.php: il fornitore non ha comunicato l'email, la si chiede qui. */
    public function email(): void
    {
        $fornitore = Social::inAttesaDiEmail();
        if ($fornitore === '') {
            $this->vai('account/accedi');
        }
        $this->vista('social-email', ['titolo' => 'Completa la registrazione · ' . config('nome'), 'fornitore' => $fornitore]);
    }

    public function completa(): void
    {
        $this->soloPost();
        try {
            Social::completa($this->campo('email', 254), $this->campo('privacy', 1) === '1');
        } catch (ErroreApi $errore) {
            $this->avviso($errore->getMessage(), 'errore');
            $this->vai(Social::inAttesaDiEmail() !== '' ? 'social/email' : 'account/accedi');
        }
        $this->avviso('Ci siamo quasi: ti abbiamo inviato un\'email per confermare l\'indirizzo. L\'account si attiva dal link che contiene.');
        $this->vai('account');
    }

    /** Toglie un metodo di accesso dall'account collegato. */
    public function scollega(): void
    {
        $this->soloPost();
        try {
            $fornitore = $this->campo('fornitore', 20);
            Social::scollega(Account::richiedi('user'), $fornitore);
            $this->avviso('Accesso con ' . Social::nome($fornitore) . ' scollegato.');
        } catch (ErroreApi $errore) {
            $this->avviso($errore->getMessage(), 'errore');
        }
        $this->vai('account', [], 'accesso');
    }
}
