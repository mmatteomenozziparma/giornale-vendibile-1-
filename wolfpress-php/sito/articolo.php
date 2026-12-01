<?php
/**
 * Pagina di un articolo di giornale.
 */
require_once __DIR__ . '/avvio.php';
extract(pagina(__FILE__));               // dati preparati dal controller (cartella controllers/)
require __DIR__ . '/header.php';
require __DIR__ . '/menu.php';
?>
<?php
$condividi = [
    ['whatsapp', 'WhatsApp', 'https://wa.me/?text=' . rawurlencode($articolo['titolo'] . ' ' . $indirizzoPubblico)],
    ['telegram', 'Telegram', 'https://t.me/share/url?url=' . rawurlencode($indirizzoPubblico) . '&text=' . rawurlencode($articolo['titolo'])],
    ['facebook', 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($indirizzoPubblico)],
    ['twitter-x', 'X', 'https://twitter.com/intent/tweet?url=' . rawurlencode($indirizzoPubblico) . '&text=' . rawurlencode($articolo['titolo'])],
    ['linkedin', 'LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode($indirizzoPubblico)],
    ['envelope', 'Email', 'mailto:?subject=' . rawurlencode($articolo['titolo']) . '&body=' . rawurlencode($indirizzoPubblico)],
];
?>
<div class="wp-colonne">
    <article class="wp-colonne-principale wp-articolo">
        <nav class="wp-briciole" aria-label="Percorso">
            <a href="<?= e(url()) ?>">Home</a> /
            <a href="<?= e(url('notizie')) ?>">Notizie</a> /
            <a href="<?= e(url('notizie', ['sezione' => $articolo['sezione']])) ?>"><?= e($articolo['sezione']) ?></a>
        </nav>

        <header>
            <a class="wp-badge" href="<?= e(url('notizie', ['sezione' => $articolo['sezione']])) ?>"><?= e($articolo['sezione']) ?></a>
            <h1><?= e($articolo['titolo']) ?></h1>
            <p class="wp-sommario"><?= e($articolo['sommario']) ?></p>
            <div class="wp-firma">
                <span class="wp-avatar" aria-hidden="true"><?= e(iniziali($articolo['autore'])) ?></span>
                <span class="wp-firma-nome">
                    <strong><?= e($articolo['autore']) ?></strong>
                    <small><a href="<?= e(url('notizie', ['testata' => $articolo['testata']])) ?>"><?= e($testata['nome'] ?? '') ?></a></small>
                </span>
                <span class="wp-meta">
                    <span><i class="bi bi-calendar3" aria-hidden="true"></i> <time datetime="<?= e($articolo['data']) ?>"><?= e(data_it($articolo['data'])) ?></time></span>
                    <span><i class="bi bi-clock" aria-hidden="true"></i> <?= (int) $articolo['minuti'] ?> min di lettura</span>
                    <span><i class="bi bi-eye" aria-hidden="true"></i> <?= e(numero((int) $articolo['letture'])) ?> letture</span>
                    <a href="#commenti"><i class="bi bi-chat-dots" aria-hidden="true"></i> <?= count($commenti) ?> <?= count($commenti) === 1 ? 'commento' : 'commenti' ?></a>
                </span>
            </div>
        </header>

        <figure class="wp-articolo-foto<?= $articolo['copertina'] === '' ? ' wp-articolo-foto-finta' : '' ?>">
            <?php View::parziale('copertina', ['articolo' => $articolo, 'pigra' => false]); ?>
        </figure>

        <div class="wp-corpo-articolo">
            <?= paragrafi($articolo['corpo']) ?>
        </div>

        <?php if (config('demo')): ?>
            <p class="wp-nota">Contenuto dimostrativo: non è una notizia verificata.</p>
        <?php endif; ?>

        <footer>
            <div class="wp-condividi" data-condividi>
                <strong>Condividi</strong>
                <?php foreach ($condividi as [$icona, $nome, $link]): ?>
                    <a href="<?= e($link) ?>"<?= $icona === 'envelope' ? '' : ' target="_blank" rel="noopener noreferrer"' ?> aria-label="Condividi con <?= e($nome) ?>" title="<?= e($nome) ?>"><i class="bi bi-<?= e($icona) ?>" aria-hidden="true"></i></a>
                <?php endforeach; ?>
                <button type="button" data-copia="<?= e($indirizzoPubblico) ?>" hidden><i class="bi bi-link-45deg" aria-hidden="true"></i> <span>Copia link</span></button>
            </div>

            <div class="wp-etichette">
                <a href="<?= e(url('notizie', ['sezione' => $articolo['sezione']])) ?>"># <?= e($articolo['sezione']) ?></a>
                <a href="<?= e(url('notizie', ['testata' => $articolo['testata']])) ?>"># <?= e($testata['nome'] ?? 'Testata') ?></a>
            </div>

            <div class="wp-autore">
                <span class="wp-avatar wp-avatar-grande" aria-hidden="true"><?= e(iniziali($articolo['autore'])) ?></span>
                <div>
                    <small>Scritto da</small>
                    <strong><?= e($articolo['autore']) ?></strong>
                    <p><?= e($testata['nome'] ?? '') ?><?= ($testata['descrizione'] ?? '') !== '' ? ' · ' . e($testata['descrizione']) : '' ?></p>
                </div>
                <a class="btn btn-wp" href="<?= e(url('sostieni', ['testata' => $articolo['testata']])) ?>"><i class="bi bi-heart" aria-hidden="true"></i> Segui o sostieni</a>
            </div>
        </footer>

        <?php View::parziale('commenti', ['articolo' => $articolo, 'commenti' => $commenti, 'utente' => $utente, 'social' => $social, 'modera' => $modera]); ?>

        <?php if ($altri): ?>
            <section aria-labelledby="titolo-altri">
                <div class="wp-titolo-sezione">
                    <h2 id="titolo-altri">Leggi anche</h2>
                    <a href="<?= e(url('notizie', ['sezione' => $articolo['sezione']])) ?>">Tutto su <?= e($articolo['sezione']) ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
                <div class="wp-griglia wp-griglia-3">
                    <?php foreach ($altri as $altro): ?>
                        <?php View::parziale('scheda_articolo', ['articolo' => $altro]); ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </article>

    <aside class="wp-colonne-lato" aria-label="Altre notizie">
        <?php View::parziale('laterale', ['piuLetti' => $piuLetti, 'ultime' => $ultime, 'utente' => $utente]); ?>
    </aside>
</div>
<?php require __DIR__ . '/footer.php'; ?>
