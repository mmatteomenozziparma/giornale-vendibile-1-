<?php
/** Scheda di un articolo: immagine sopra, sezione, titolo e dati. Variabile: $articolo. */
$indirizzo = url('notizie/articolo', ['slug' => $articolo['slug']]);
?>
<article class="wp-card h-100">
    <a class="wp-card-foto" href="<?= e($indirizzo) ?>" tabindex="-1" aria-hidden="true"><?php View::parziale('copertina', ['articolo' => $articolo]); ?></a>
    <div class="wp-card-testo">
        <a class="wp-badge" href="<?= e(url('notizie', ['sezione' => $articolo['sezione']])) ?>"><?= e($articolo['sezione']) ?></a>
        <h3><a href="<?= e($indirizzo) ?>"><?= e($articolo['titolo']) ?></a></h3>
        <small class="wp-meta">
            <span><?= e(Testata::nome($articolo['testata'])) ?></span>
            <span><time datetime="<?= e($articolo['data']) ?>"><?= e(data_it($articolo['data'])) ?></time></span>
        </small>
    </div>
</article>
