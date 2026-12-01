<?php
/**
 * Notizie: elenco filtrabile per sezione e testata.
 */
require_once __DIR__ . '/avvio.php';
extract(pagina(__FILE__));               // dati preparati dal controller (cartella controllers/)
require __DIR__ . '/header.php';
require __DIR__ . '/menu.php';
?>
<nav class="wp-briciole" aria-label="Percorso">
    <a href="<?= e(url()) ?>">Home</a> / <a href="<?= e(url('notizie')) ?>">Notizie</a><?= $intestazione !== 'Tutte le notizie' ? ' / ' . e($intestazione) : '' ?>
</nav>

<header class="wp-intestazione-pagina">
    <span class="wp-occhiello">Notizie</span>
    <h1><?= e($intestazione) ?></h1>
    <p><?= (int) $totale ?> <?= $totale === 1 ? 'articolo pubblicato' : 'articoli pubblicati' ?> dalle testate della piattaforma<?= $pagine > 1 ? ' · pagina ' . (int) $pagina . ' di ' . (int) $pagine : '' ?>.</p>
</header>

<div class="wp-filtri">
    <div class="wp-etichette" role="group" aria-label="Filtra per sezione">
        <a class="<?= $sezione === '' ? 'attiva' : '' ?>" href="<?= e(url('notizie', $testata !== '' ? ['testata' => $testata] : [])) ?>">Tutte le sezioni</a>
        <?php foreach ($sezioni as $nome): ?>
            <a class="<?= $nome === $sezione ? 'attiva' : '' ?>" href="<?= e(url('notizie', ['sezione' => $nome] + ($testata !== '' ? ['testata' => $testata] : []))) ?>"<?= $nome === $sezione ? ' aria-current="true"' : '' ?>><?= e($nome) ?></a>
        <?php endforeach; ?>
    </div>

    <form method="get" action="<?= e(url('notizie')) ?>" class="wp-filtro-testata">
        <?php if ($sezione !== ''): ?>
            <input type="hidden" name="sezione" value="<?= e($sezione) ?>">
        <?php endif; ?>
        <label class="form-label mb-0" for="testata">Testata</label>
        <select class="form-select" id="testata" name="testata">
            <option value="">Tutte le testate</option>
            <?php foreach ($testate as $voceTestata): ?>
                <option value="<?= e($voceTestata['id']) ?>"<?= selezionato($voceTestata['id'], $testata) ?>><?= e($voceTestata['nome']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-wp-bordo" type="submit">Filtra</button>
    </form>
</div>

<div class="wp-colonne">
    <div class="wp-colonne-principale">
        <?php if (!$articoli): ?>
            <div class="wp-scheda">
                <h2>Nessun articolo</h2>
                <p class="mb-0">Non ci sono articoli pubblicati con questi filtri. <a href="<?= e(url('notizie')) ?>">Vedi tutte le notizie</a>.</p>
            </div>
        <?php endif; ?>
        <?php foreach ($articoli as $articolo): ?>
            <?php View::parziale('riga_articolo', ['articolo' => $articolo]); ?>
        <?php endforeach; ?>

        <?php if ($pagine > 1): ?>
            <?php $filtri = array_filter(['sezione' => $sezione, 'testata' => $testata]); ?>
            <nav class="wp-pagine" aria-label="Pagine dell'elenco">
                <?php if ($pagina > 1): ?>
                    <a class="btn btn-wp-bordo" href="<?= e(url('notizie', $filtri + ($pagina > 2 ? ['pagina' => $pagina - 1] : []))) ?>" rel="prev"><i class="bi bi-arrow-left" aria-hidden="true"></i> Più recenti</a>
                <?php endif; ?>
                <span>Pagina <?= (int) $pagina ?> di <?= (int) $pagine ?></span>
                <?php if ($pagina < $pagine): ?>
                    <a class="btn btn-wp" href="<?= e(url('notizie', $filtri + ['pagina' => $pagina + 1])) ?>" rel="next">Meno recenti <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>

    <aside class="wp-colonne-lato" aria-label="I più letti">
        <?php View::parziale('laterale', ['piuLetti' => $piuLetti, 'utente' => $utente]); ?>
    </aside>
</div>
<?php require __DIR__ . '/footer.php'; ?>
