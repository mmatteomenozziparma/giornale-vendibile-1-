<?php
/**
 * Colonna laterale di home, elenco e articolo: i più letti e, se passati, le ultime notizie.
 * Variabili: $piuLetti, $ultime (facoltativa), $utente.
 */
?>
<section class="wp-box" aria-labelledby="lato-piu-letti">
    <h2 class="wp-box-titolo" id="lato-piu-letti"><i class="bi bi-fire" aria-hidden="true"></i> I più letti</h2>
    <ol class="wp-classifica">
        <?php foreach ($piuLetti as $articolo): ?>
            <li>
                <a href="<?= e(url('notizie/articolo', ['slug' => $articolo['slug']])) ?>"><?= e($articolo['titolo']) ?></a>
                <small><?= e($articolo['sezione']) ?> · <?= e(numero((int) $articolo['letture'])) ?> letture</small>
            </li>
        <?php endforeach; ?>
    </ol>
</section>

<?php if (!empty($ultime)): ?>
    <section class="wp-box" aria-labelledby="lato-ultime">
        <h2 class="wp-box-titolo" id="lato-ultime"><i class="bi bi-lightning-charge" aria-hidden="true"></i> Ultime notizie</h2>
        <?php foreach ($ultime as $articolo): ?>
            <a class="wp-mini" href="<?= e(url('notizie/articolo', ['slug' => $articolo['slug']])) ?>">
                <span class="wp-mini-foto"><?php View::parziale('copertina', ['articolo' => $articolo]); ?></span>
                <span><strong><?= e($articolo['titolo']) ?></strong><small><?= e(data_it($articolo['data'], false)) ?></small></span>
            </a>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<?php if (!$utente): ?>
    <section class="wp-box wp-box-scuro" aria-labelledby="lato-account">
        <h2 class="wp-box-titolo" id="lato-account">Entra nella comunità</h2>
        <p>Segui testate e politici, sostieni chi ti informa e ritrova tutto nel tuo account.</p>
        <a class="btn btn-wp-chiaro w-100" href="<?= e(url('account/registrati')) ?>">Registrati gratis</a>
        <a class="wp-box-link" href="<?= e(url('account/accedi')) ?>">Hai già un account? Accedi</a>
    </section>
<?php endif; ?>
