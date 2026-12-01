<?php
/** Articolo in un elenco, stile blog: immagine a sinistra, titolo, sommario e dati. Variabile: $articolo. */
$indirizzo = url('notizie/articolo', ['slug' => $articolo['slug']]);
?>
<article class="wp-riga">
    <a class="wp-riga-foto" href="<?= e($indirizzo) ?>" tabindex="-1" aria-hidden="true"><?php View::parziale('copertina', ['articolo' => $articolo]); ?></a>
    <div class="wp-riga-testo">
        <a class="wp-badge" href="<?= e(url('notizie', ['sezione' => $articolo['sezione']])) ?>"><?= e($articolo['sezione']) ?></a>
        <h3><a href="<?= e($indirizzo) ?>"><?= e($articolo['titolo']) ?></a></h3>
        <p><?= e($articolo['sommario']) ?></p>
        <small class="wp-meta">
            <span><i class="bi bi-person" aria-hidden="true"></i> <?= e($articolo['autore']) ?></span>
            <span><i class="bi bi-clock" aria-hidden="true"></i> <time datetime="<?= e($articolo['data']) ?>"><?= e(data_it($articolo['data'])) ?></time></span>
            <span><i class="bi bi-eye" aria-hidden="true"></i> <?= e(numero((int) $articolo['letture'])) ?></span>
        </small>
    </div>
</article>
