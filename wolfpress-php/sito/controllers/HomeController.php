<?php
/**
 * Home del sito, impaginata come la prima pagina di un quotidiano:
 * apertura, notizie di spalla, più letti, Atlante Civico, sezioni, agenda e testate.
 */
declare(strict_types=1);

final class HomeController extends SitoController
{
    protected string $voce = 'home';

    /** La sezione che apre i blocchi tematici: il sito parla prima di tutto di politica. */
    private const SEZIONE_PRINCIPALE = 'Politica';

    public function index(): void
    {
        $pubblicati = Articolo::pubblicati();
        $apertura = $pubblicati[0] ?? null;

        // Sotto l'apertura: altri titoli della stessa sezione, come i richiami di un quotidiano.
        // Accanto: tre notizie di spalla. Sotto l'apertura: altre due, affiancate.
        $correlati = $spalla = $sotto = [];
        foreach (array_slice($pubblicati, 1) as $articolo) {
            if ($apertura !== null && $articolo['sezione'] === $apertura['sezione'] && count($correlati) < 2) {
                $correlati[] = $articolo;
            } elseif (count($spalla) < 3) {
                $spalla[] = $articolo;
            } elseif (count($sotto) < 2) {
                $sotto[] = $articolo;
            }
        }

        // Blocchi per sezione: prima la politica, poi le sezioni con più articoli.
        $perSezione = [];
        foreach ($pubblicati as $articolo) {
            if ($articolo['sezione'] !== '' && $articolo !== $apertura) {
                $perSezione[$articolo['sezione']][] = $articolo;
            }
        }
        uksort($perSezione, static fn (string $a, string $b): int =>
            [$b === self::SEZIONE_PRINCIPALE, count($perSezione[$b])] <=> [$a === self::SEZIONE_PRINCIPALE, count($perSezione[$a])] ?: strcmp($a, $b));

        $this->vista('index', [
            'titolo' => config('nome') . ' · ' . config('motto'),
            'apertura' => $apertura,
            'correlati' => $correlati,
            'spalla' => $spalla,
            'sotto' => $sotto,
            'ultime' => array_slice($pubblicati, 0, 5),
            'piuLetti' => Articolo::piuLetti(5),
            'sezioni' => array_map(static fn (array $articoli): array => array_slice($articoli, 0, 3), array_slice($perSezione, 0, 4, true)),
            'politici' => Politico::tutti(),
            'partiti' => Partito::tutti(),
            'testate' => Testata::tutti(),
            'eventi' => array_slice(Evento::pubblici(), 0, 4),
        ]);
    }
}
