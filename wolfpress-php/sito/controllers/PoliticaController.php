<?php
/**
 * Politica: partiti, candidati ed eletti (i modelli "Atlante civico" delle schermate).
 */
declare(strict_types=1);

final class PoliticaController extends SitoController
{
    protected string $voce = 'politica';
    protected string $contesto = 'atlante';

    /** Indice: partiti, persone e tabella dei modelli (candidatura e mandato per livello). */
    public function index(): void
    {
        $this->vista('politica', [
            'titolo' => 'Politica · ' . config('nome'),
            'partiti' => Partito::tutti(),
            'politici' => Politico::tutti(),
            'notizie' => array_slice(Articolo::filtra('Politica'), 0, 3),
        ]);
    }

    /** Sezione regionale di un partito. */
    public function partito(): void
    {
        $partito = Partito::trova($this->parametro('id')) ?? (Partito::tutti()[0] ?? null);
        if ($partito === null || ($this->parametro('id') !== '' && $partito['id'] !== $this->parametro('id'))) {
            $this->pagina404('Il partito richiesto non esiste.');
            return;
        }
        $this->vista('partito', [
            'titolo' => $partito['nome'] . ' · ' . $partito['sezione'] . ' · ' . config('nome'),
            'descrizione' => $partito['descrizione'],
            'partito' => $partito,
            'politici' => Politico::perPartito($partito['id']),
        ]);
    }

    /** Scheda di candidatura o di mandato di un politico. */
    public function profilo(): void
    {
        $politico = Politico::trova($this->parametro('livello'));
        $tipo = $this->parametro('tipo') ?: 'candidatura';
        if ($politico === null || !isset(Politico::SCENARI[$tipo])) {
            $this->pagina404('La scheda politica richiesta non esiste.');
            return;
        }
        $this->vista('politico', [
            'titolo' => $politico['nome'] . ' · ' . $politico[$tipo]['ruolo'] . ' · ' . config('nome'),
            'descrizione' => $politico['bio'],
            'politico' => $politico,
            'tipo' => $tipo,
            'dati' => $politico[$tipo],
            'livello' => Politico::livello($politico),
            'articoli' => ArticoloPolitico::pubblicati($politico['db_id']),
        ]);
    }

    /** Articolo firmato da un politico. */
    public function articolo(): void
    {
        $articolo = ArticoloPolitico::pubblicatoPerSlug($this->parametro('slug', 240));
        if ($articolo === null) {
            $this->pagina404('L\'articolo non esiste oppure non è più pubblicato.');
            return;
        }
        $this->vista('articolo-politico', [
            'titolo' => $articolo['titolo'] . ' · ' . config('nome'),
            'descrizione' => $articolo['sommario'],
            'articolo' => $articolo,
        ]);
    }
}
