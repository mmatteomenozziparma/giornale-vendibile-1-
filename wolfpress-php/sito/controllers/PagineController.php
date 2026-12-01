<?php
/**
 * Pagine informative del sito (testo fisso).
 */
declare(strict_types=1);

final class PagineController extends SitoController
{
    public function chiSiamo(): void
    {
        $this->voce = 'chi-siamo';
        $this->pagina('chi-siamo', 'Chi siamo', [
            config('nome') . ' racconta la politica di Parma e della sua provincia, dal Po all\'Appennino. È anche una piattaforma per giornali digitali indipendenti: il fornitore gestisce la tecnologia, ogni editore gestisce in autonomia la propria testata.',
            'Su questo sito i lettori trovano le notizie pubblicate dalle testate ospitate e le schede di partiti, candidati ed eletti, organizzate per livello istituzionale.',
            'Redazioni, politici e tecnici lavorano invece nel portale riservato, dove scrivono gli articoli, aggiornano le schede e seguono l\'assistenza.',
        ]);
    }

    public function privacy(): void
    {
        $this->pagina('privacy', 'Privacy', [
            'Questo sito non usa cookie di profilazione, non incorpora tracciatori e non carica risorse da servizi esterni.',
            'Le pagine di lettura non richiedono registrazione e non creano cookie. L\'area account e il portale riservato usano un solo cookie tecnico di sessione, necessario per l\'accesso.',
            'L\'indirizzo email degli iscritti è conservato cifrato e la password solo come impronta non reversibile. I pagamenti avvengono sulle pagine di Stripe: i dati della carta non passano da questo sito.',
            'Dal tuo account puoi scaricare una copia di tutti i tuoi dati e cancellare l\'account. Seguire una testata o un politico non ti iscrive alla newsletter: serve una tua scelta esplicita, che puoi revocare in ogni momento e che scade se non la rinnovi.',
            'Gli account non usati per molto tempo vengono cancellati dopo un avviso per email; i ticket di assistenza chiusi vengono cancellati dopo un periodo definito. Le ricevute dei pagamenti restano per gli obblighi di legge, senza altri dati personali.',
            'Prima dell\'uso reale servono un titolare del trattamento, un\'informativa completa con i tempi di conservazione scelti e la valutazione dei servizi di hosting.',
        ]);
    }

    public function accessibilita(): void
    {
        $this->pagina('accessibilita', 'Accessibilità', [
            'Il sito è costruito con struttura semantica, navigazione da tastiera, contrasti leggibili e rispetto della preferenza di movimento ridotto.',
            'È ancora necessaria una verifica completa WCAG 2.2 AA con tecnologie assistive prima della pubblicazione.',
        ]);
    }

    private function pagina(string $file, string $titolo, array $paragrafi): void
    {
        $this->vista($file, [
            'titolo' => $titolo . ' · ' . config('nome'),
            'intestazione' => $titolo,
            'paragrafi' => $paragrafi,
        ]);
    }
}
