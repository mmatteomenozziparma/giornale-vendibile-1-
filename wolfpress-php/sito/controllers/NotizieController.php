<?php
/**
 * Notizie: elenco filtrabile per sezione e testata, e pagina del singolo articolo.
 */
declare(strict_types=1);

final class NotizieController extends SitoController
{
    protected string $voce = 'notizie';
    protected string $contesto = 'giornale';

    private const PER_PAGINA = 10;

    public function index(): void
    {
        $sezione = $this->tra($this->parametro('sezione'), Articolo::sezioni(), '');
        $testata = $this->tra($this->parametro('testata'), array_column(Testata::tutti(), 'id'), '');

        $this->testataMenu = $testata;
        $titolo = 'Tutte le notizie';
        if ($sezione !== '') {
            $titolo = $sezione;
        } elseif ($testata !== '') {
            $titolo = Testata::nome($testata);
        }

        // Dieci articoli per pagina.
        $tutti = Articolo::filtra($sezione, $testata);
        $pagine = max(1, (int) ceil(count($tutti) / self::PER_PAGINA));
        $pagina = min($pagine, max(1, (int) $this->parametro('pagina', 4)));

        $this->vista('notizie', [
            'titolo' => $titolo . ($pagina > 1 ? " · pagina $pagina" : '') . ' · ' . config('nome'),
            'intestazione' => $titolo,
            'totale' => count($tutti),
            'pagina' => $pagina,
            'pagine' => $pagine,
            'piuLetti' => Articolo::piuLetti(5),
            'articoli' => array_slice($tutti, ($pagina - 1) * self::PER_PAGINA, self::PER_PAGINA),
            'sezioni' => Articolo::sezioni(),
            'testate' => Testata::tutti(),
            'sezione' => $sezione,
            'testata' => $testata,
        ]);
    }

    public function articolo(): void
    {
        $articolo = Articolo::pubblicatoPerSlug($this->parametro('slug'));
        if ($articolo === null) {
            $this->pagina404('L\'articolo non esiste oppure non è più pubblicato.');
            return;
        }

        $this->testataMenu = $articolo['testata'];
        Letture::segna($articolo['id']);
        $altri = array_values(array_filter(
            Articolo::filtra($articolo['sezione']),
            static fn (array $a): bool => $a['id'] !== $articolo['id']
        ));

        // «Leggi anche»: prima la stessa sezione, poi le notizie più recenti fino ad averne tre.
        foreach (Articolo::pubblicati() as $recente) {
            if (count($altri) >= 3) {
                break;
            }
            if ($recente['id'] !== $articolo['id'] && !in_array($recente, $altri, true)) {
                $altri[] = $recente;
            }
        }

        $this->vista('articolo', [
            'titolo' => $articolo['titolo'] . ' · ' . config('nome'),
            'descrizione' => $articolo['sommario'],
            'articolo' => $articolo,
            'testata' => Testata::trova($articolo['testata']),
            'altri' => array_slice($altri, 0, 3),
            'piuLetti' => Articolo::piuLetti(5),
            'ultime' => array_slice(array_values(array_filter(Articolo::pubblicati(), static fn (array $a): bool => $a['id'] !== $articolo['id'])), 0, 4),
            // Indirizzo completo della pagina, per i pulsanti di condivisione.
            'indirizzoPubblico' => (Config::get('SITO_URL') !== '' ? rtrim(Config::get('SITO_URL'), '/') : 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . APP_BASE)
                . '/articolo.php?slug=' . rawurlencode($articolo['slug']),
        ]);
    }
}
