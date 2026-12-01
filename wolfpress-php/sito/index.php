<?php
/**
 * Home del sito, in stile blog di notizie: mosaico in evidenza, flusso delle ultime
 * notizie con colonna laterale, righe per sezione, Atlante Civico.
 */
require_once __DIR__ . '/avvio.php';
extract(pagina(__FILE__));               // dati preparati dal controller (cartella controllers/)
require __DIR__ . '/header.php';
require __DIR__ . '/menu.php';

$indirizzo = static fn (array $articolo): string => url('notizie/articolo', ['slug' => $articolo['slug']]);
?>
<h1 class="visually-hidden"><?= e(config('nome')) ?>: <?= e(config('motto')) ?></h1>

<?php if (!$mosaico): ?>
    <section class="wp-scheda"><p class="mb-0">Non ci sono ancora notizie pubblicate.</p></section>
<?php else: ?>
    <section class="wp-mosaico wp-mosaico-<?= count($mosaico) ?>" aria-label="In evidenza">
        <?php foreach ($mosaico as $posizione => $articolo): ?>
            <article class="wp-tessera<?= $posizione === 0 ? ' wp-tessera-grande' : '' ?>">
                <?php View::parziale('copertina', ['articolo' => $articolo, 'pigra' => false]); ?>
                <div class="wp-tessera-testo">
                    <span class="wp-badge"><?= e($articolo['sezione']) ?></span>
                    <h2><a href="<?= e($indirizzo($articolo)) ?>"><?= e($articolo['titolo']) ?></a></h2>
                    <?php if ($posizione === 0): ?><p><?= e($articolo['sommario']) ?></p><?php endif; ?>
                    <small><?= e($articolo['autore']) ?> · <time datetime="<?= e($articolo['data']) ?>"><?= e(data_it($articolo['data'], false)) ?></time></small>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<div class="wp-colonne">
    <div class="wp-colonne-principale">
        <section aria-labelledby="titolo-ultime">
            <div class="wp-titolo-sezione">
                <h2 id="titolo-ultime">Ultime notizie</h2>
                <a href="<?= e(url('notizie')) ?>">Vedi tutte <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
            <?php foreach ($flusso as $articolo): ?>
                <?php View::parziale('riga_articolo', ['articolo' => $articolo]); ?>
            <?php endforeach; ?>
            <?php if (!$flusso): ?>
                <p class="wp-sottotitolo">Le altre notizie compariranno qui.</p>
            <?php else: ?>
                <a class="btn btn-wp w-100 mt-3" href="<?= e(url('notizie')) ?>">Tutte le notizie <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            <?php endif; ?>
        </section>
    </div>

    <aside class="wp-colonne-lato" aria-label="In evidenza e servizi">
        <?php View::parziale('laterale', ['piuLetti' => $piuLetti, 'utente' => $utente]); ?>

        <section class="wp-box" aria-labelledby="titolo-agenda">
            <h2 class="wp-box-titolo" id="titolo-agenda"><i class="bi bi-calendar-event" aria-hidden="true"></i> Agenda</h2>
            <?php if (!$eventi): ?>
                <p class="wp-sottotitolo mb-0">Non ci sono eventi pubblici in programma.</p>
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
            <a class="wp-box-link" href="<?= e(url('eventi')) ?>">Tutti gli eventi</a>
        </section>

        <section class="wp-box" aria-labelledby="titolo-testate">
            <h2 class="wp-box-titolo" id="titolo-testate"><i class="bi bi-newspaper" aria-hidden="true"></i> Le testate</h2>
            <?php foreach ($testate as $testata): ?>
                <a class="wp-testata-riga" href="<?= e(url('notizie', ['testata' => $testata['id']])) ?>">
                    <strong><?= e($testata['nome']) ?></strong>
                    <span><?= e($testata['descrizione']) ?></span>
                </a>
            <?php endforeach; ?>
        </section>
    </aside>
</div>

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

<?php foreach ($sezioni as $nome => $articoli): ?>
    <section aria-labelledby="sezione-<?= e(md5($nome)) ?>">
        <div class="wp-titolo-sezione">
            <h2 id="sezione-<?= e(md5($nome)) ?>"><?= e($nome) ?></h2>
            <a href="<?= e(url('notizie', ['sezione' => $nome])) ?>">Tutto su <?= e($nome) ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
        <div class="wp-griglia">
            <?php foreach ($articoli as $articolo): ?>
                <?php View::parziale('scheda_articolo', ['articolo' => $articolo]); ?>
            <?php endforeach; ?>
        </div>
    </section>
<?php endforeach; ?>
<?php require __DIR__ . '/footer.php'; ?>
