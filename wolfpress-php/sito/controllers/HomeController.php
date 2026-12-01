<?php
/**
 * Home del sito, in stile blog di notizie: mosaico in evidenza, flusso delle ultime
 * notizie con colonna laterale, righe per sezione, Atlante Civico.
 */
declare(strict_types=1);

final class HomeController extends SitoController
{
    protected string $voce = 'home';

    /** La sezione che apre le righe tematiche: il sito parla prima di tutto di politica. */
    private const SEZIONE_PRINCIPALE = 'Politica';

    public function index(): void
    {
        $pubblicati = Articolo::pubblicati();

        // Righe per sezione: prima la politica, poi le sezioni con più articoli.
        $perSezione = [];
        foreach ($pubblicati as $articolo) {
            if ($articolo['sezione'] !== '') {
                $perSezione[$articolo['sezione']][] = $articolo;
            }
        }
        uksort($perSezione, static fn (string $a, string $b): int =>
            [$b === self::SEZIONE_PRINCIPALE, count($perSezione[$b])] <=> [$a === self::SEZIONE_PRINCIPALE, count($perSezione[$a])] ?: strcmp($a, $b));

        $this->vista('index', [
            'titolo' => config('nome') . ' · ' . config('motto'),
            'mosaico' => array_slice($pubblicati, 0, 5),
            'flusso' => array_slice($pubblicati, 5, 8),
            'piuLetti' => Articolo::piuLetti(5),
            'sezioni' => array_map(static fn (array $articoli): array => array_slice($articoli, 0, 4), array_slice($perSezione, 0, 3, true)),
            'politici' => Politico::tutti(),
            'partiti' => Partito::tutti(),
            'testate' => Testata::tutti(),
            'eventi' => array_slice(Evento::pubblici(), 0, 4),
        ]);
    }
}
