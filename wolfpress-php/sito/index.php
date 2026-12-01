<?php
/**
 * Home del sito, impaginata come la prima pagina di un quotidiano:
 * ultime notizie, apertura con richiami, notizie di spalla, più letti,
 * Atlante Civico, blocchi per sezione, agenda e testate.
 */
require_once __DIR__ . '/avvio.php';
extract(pagina(__FILE__));               // dati preparati dal controller (cartella controllers/)
require __DIR__ . '/header.php';
require __DIR__ . '/menu.php';

$indirizzo = static fn (array $articolo): string => url('notizie/articolo', ['slug' => $articolo['slug']]);
?>
<?php if (!$apertura): ?>
    <section class="wp-scheda">
        <h1><?= e(config('nome')) ?></h1>
        <p class="mb-0">Non ci sono ancora notizie pubblicate.</p>
    </section>
<?php else: ?>
    <section class="wp-ultime" aria-labelledby="titolo-ultime">
        <h2 id="titolo-ultime">Ultime notizie</h2>
        <ul>
            <?php foreach ($ultime as $articolo): ?>
                <li>
                    <time datetime="<?= e($articolo['data']) ?>"><?= e(data_it($articolo['data'], false)) ?></time>
                    <a href="<?= e($indirizzo($articolo)) ?>"><?= e($articolo['titolo']) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
        <a class="wp-ultime-tutte" href="<?= e(url('notizie')) ?>">Tutte <i class="bi bi-chevron-right" aria-hidden="true"></i></a>
    </section>

    <section class="wp-prima" aria-label="In primo piano">
        <div class="wp-prima-apertura">
            <span class="wp-occhiello">
                <a href="<?= e(url('notizie', ['sezione' => $apertura['sezione']])) ?>"><?= e($apertura['sezione']) ?></a>
            </span>
            <h1><a href="<?= e($indirizzo($apertura)) ?>"><?= e($apertura['titolo']) ?></a></h1>
            <p class="wp-prima-sommario"><?= e($apertura['sommario']) ?></p>
            <p class="wp-firma-breve">di <strong><?= e($apertura['autore']) ?></strong> · <?= e(Testata::nome($apertura['testata'])) ?> · <time datetime="<?= e($apertura['data']) ?>"><?= e(data_it($apertura['data'])) ?></time></p>
            <?php if ($correlati): ?>
                <ul class="wp-richiami">
                    <?php foreach ($correlati as $articolo): ?>
                        <li><a href="<?= e($indirizzo($articolo)) ?>"><?= e($articolo['titolo']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php if ($sotto): ?>
                <div class="wp-prima-sotto">
                    <?php foreach ($sotto as $articolo): ?>
                        <article class="wp-titolo-notizia">
                            <span class="wp-occhiello">
                                <a href="<?= e(url('notizie', ['sezione' => $articolo['sezione']])) ?>"><?= e($articolo['sezione']) ?></a>
                            </span>
                            <h2><a href="<?= e($indirizzo($articolo)) ?>"><?= e($articolo['titolo']) ?></a></h2>
                            <p><?= e($articolo['sommario']) ?></p>
                            <small><?= e(Testata::nome($articolo['testata'])) ?> · <time datetime="<?= e($articolo['data']) ?>"><?= e(data_it($articolo['data'], false)) ?></time></small>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="wp-prima-spalla">
            <?php foreach ($spalla as $articolo): ?>
                <article class="wp-titolo-notizia">
                    <span class="wp-occhiello">
                        <a href="<?= e(url('notizie', ['sezione' => $articolo['sezione']])) ?>"><?= e($articolo['sezione']) ?></a>
                    </span>
                    <h2><a href="<?= e($indirizzo($articolo)) ?>"><?= e($articolo['titolo']) ?></a></h2>
                    <p><?= e($articolo['sommario']) ?></p>
                    <small><?= e(Testata::nome($articolo['testata'])) ?> · <time datetime="<?= e($articolo['data']) ?>"><?= e(data_it($articolo['data'], false)) ?></time></small>
                </article>
            <?php endforeach; ?>
        </div>

        <aside class="wp-prima-letti" aria-labelledby="titolo-piu-letti">
            <h2 class="wp-fascia" id="titolo-piu-letti">I più letti</h2>
            <ol class="wp-classifica">
                <?php foreach ($piuLetti as $articolo): ?>
                    <li>
                        <a href="<?= e($indirizzo($articolo)) ?>"><?= e($articolo['titolo']) ?></a>
                        <small><?= e($articolo['sezione']) ?> · <?= e(numero((int) $articolo['letture'])) ?> letture</small>
                    </li>
                <?php endforeach; ?>
            </ol>
        </aside>
    </section>
<?php endif; ?>

<section class="wp-atlante-home" aria-labelledby="titolo-politica">
    <div class="wp-atlante-home-testa">
        <div>
            <span class="wp-occhiello">Atlante Civico</span>
            <h2 id="titolo-politica">Chi governa e chi si candida</h2>
        </div>
        <a class="btn btn-wp-chiaro" href="<?= e(url('politica')) ?>">Partiti, candidati ed eletti <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
    <div class="wp-atlante-home-corpo">
        <div class="wp-atlante-home-partiti">
            <h3>Partiti</h3>
            <?php foreach ($partiti as $partito): ?>
                <a class="wp-partito-riga" href="<?= e(url('politica/partito', ['id' => $partito['id']])) ?>">
                    <strong><?= e($partito['nome']) ?></strong>
                    <span><?= e(demo('Partito dimostrativo', 'Partito')) ?> · <?= e($partito['sezione']) ?></span>
                </a>
            <?php endforeach; ?>
            <?php if (!$partiti): ?><p>Nessun partito pubblicato.</p><?php endif; ?>
        </div>
        <div class="wp-atlante-home-persone">
            <h3>Dal Comune al Parlamento europeo</h3>
            <ul>
                <?php foreach ($politici as $politico): ?>
                    <li>
                        <span class="wp-avatar" aria-hidden="true"><?= e(iniziali($politico['nome'])) ?></span>
                        <span class="wp-atlante-home-nome">
                            <strong><?= e($politico['nome']) ?></strong>
                            <small><?= e(Politico::livello($politico)) ?></small>
                        </span>
                        <a href="<?= e(url('politica/profilo', ['livello' => $politico['id'], 'tipo' => 'candidatura'])) ?>" aria-label="Candidatura di <?= e($politico['nome']) ?>">Candidatura</a>
                        <a href="<?= e(url('politica/profilo', ['livello' => $politico['id'], 'tipo' => 'mandato'])) ?>" aria-label="Mandato di <?= e($politico['nome']) ?>">Mandato</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</section>

<div class="wp-sotto">
    <div class="wp-sotto-sezioni">
        <?php foreach ($sezioni as $nome => $articoli): ?>
            <section class="wp-blocco" aria-labelledby="sezione-<?= e(md5($nome)) ?>">
                <div class="wp-fascia">
                    <h2 id="sezione-<?= e(md5($nome)) ?>"><a href="<?= e(url('notizie', ['sezione' => $nome])) ?>"><?= e($nome) ?></a></h2>
                    <a href="<?= e(url('notizie', ['sezione' => $nome])) ?>">Tutte <i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                </div>
                <?php foreach ($articoli as $posizione => $articolo): ?>
                    <article class="wp-titolo-notizia<?= $posizione === 0 ? ' wp-titolo-grande' : '' ?>">
                        <h3><a href="<?= e($indirizzo($articolo)) ?>"><?= e($articolo['titolo']) ?></a></h3>
                        <?php if ($posizione === 0): ?><p><?= e($articolo['sommario']) ?></p><?php endif; ?>
                        <small><?= e(Testata::nome($articolo['testata'])) ?> · <time datetime="<?= e($articolo['data']) ?>"><?= e(data_it($articolo['data'], false)) ?></time></small>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </div>

    <aside class="wp-sotto-lato">
        <section aria-labelledby="titolo-agenda">
            <div class="wp-fascia">
                <h2 id="titolo-agenda"><a href="<?= e(url('eventi')) ?>">Agenda</a></h2>
                <a href="<?= e(url('eventi')) ?>">Tutti <i class="bi bi-chevron-right" aria-hidden="true"></i></a>
            </div>
            <?php if (!$eventi): ?>
                <p class="wp-sottotitolo">Non ci sono eventi pubblici in programma.</p>
            <?php endif; ?>
            <?php foreach ($eventi as $evento): ?>
                <?php [$giorno, $mese] = giorno_mese($evento['data']); ?>
                <a class="wp-appuntamento" href="<?= e(url('eventi', [], 'evento-' . $evento['id'])) ?>">
                    <span class="wp-data"><b><?= e($giorno) ?></b><small><?= e($mese) ?></small></span>
                    <span>
                        <strong><?= e($evento['titolo']) ?></strong>
                        <small><?= $evento['ora'] !== '' ? 'ore ' . e($evento['ora']) : '' ?><?= $evento['ora'] !== '' && $evento['luogo'] !== '' ? ' · ' : '' ?><?= e($evento['luogo']) ?></small>
                    </span>
                </a>
            <?php endforeach; ?>
        </section>

        <section aria-labelledby="titolo-testate">
            <div class="wp-fascia">
                <h2 id="titolo-testate"><a href="<?= e(url('testate')) ?>">Le testate</a></h2>
                <a href="<?= e(url('testate')) ?>">Tutte <i class="bi bi-chevron-right" aria-hidden="true"></i></a>
            </div>
            <?php foreach ($testate as $testata): ?>
                <a class="wp-testata-riga" href="<?= e(url('notizie', ['testata' => $testata['id']])) ?>">
                    <strong><?= e($testata['nome']) ?></strong>
                    <span><?= e($testata['descrizione']) ?></span>
                </a>
            <?php endforeach; ?>
        </section>
    </aside>
</div>
<?php require __DIR__ . '/footer.php'; ?>
