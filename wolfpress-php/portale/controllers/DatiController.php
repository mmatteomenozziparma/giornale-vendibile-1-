<?php
/**
 * I MIEI DATI: ogni utente del portale può scaricare i propri dati personali;
 * un politico può anche cancellare il proprio account.
 * La logica è nel backend: classe Privacy.
 */
declare(strict_types=1);

final class DatiController extends PortaleController
{
    protected string $area = 'home';
    protected string $voce = 'dati';

    public function index(): void
    {
        $this->vista('i-miei-dati', [
            'titolo' => 'I miei dati · ' . config('nome'),
            'cancellabile' => in_array(Auth::ruolo(), Privacy::CANCELLABILI, true),
            'mesiInattivita' => Privacy::giorni('PRIVACY_INATTIVITA_MESI', 24),
            'mesiTicket' => Privacy::giorni('PRIVACY_TICKET_MESI', 24),
        ]);
    }

    /** Scarica un file JSON con tutti i dati personali dell'account collegato. */
    public function scarica(): void
    {
        $this->soloPost();
        try {
            $dati = Privacy::esporta(Account::richiedi());
        } catch (ErroreApi $errore) {
            $this->avviso($errore->getMessage(), 'errore');
            $this->vai('dati');
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="i-miei-dati-' . date('Y-m-d') . '.json"');
        echo json_encode($dati, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /** Cancella l'account collegato (solo politici), dopo conferma con la password. */
    public function elimina(): void
    {
        $this->soloPost();
        if ($this->campo('conferma', 1) !== '1') {
            $this->avviso('Per cancellare l\'account spunta la casella di conferma.', 'errore');
            $this->vai('dati', [], 'cancella');
        }
        try {
            Privacy::eliminaMio(Account::richiedi(), (string) ($_POST['password'] ?? ''));
        } catch (ErroreApi $errore) {
            $this->avviso($errore->getMessage(), 'errore');
            $this->vai('dati', [], 'cancella');
        }
        Auth::esci();
        $this->avviso('Il tuo account è stato cancellato. Ti abbiamo inviato un\'email di conferma.');
        $this->vai('accesso');
    }
}
