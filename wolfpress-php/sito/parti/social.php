<?php
/**
 * Pulsanti «Continua con...» per i fornitori configurati nel file .env.
 * Variabili: $social (['google' => 'Google', ...]), $collegati (facoltativa: fornitori già collegati, da non mostrare),
 * $torna (facoltativa: slug dell'articolo a cui tornare dopo l'accesso).
 */
$social = array_diff_key($social, array_flip($collegati ?? []));
if (!$social) {
    return;
}
$icone = ['x' => 'twitter-x'];
?>
<div class="wp-social" role="group" aria-label="Continua con un account esterno">
    <span class="wp-social-etichetta">Continua con</span>
    <?php foreach ($social as $slug => $nome): ?>
        <a class="wp-social-pulsante wp-social-<?= e($slug) ?>" href="<?= e(url('social/avvia', ['fornitore' => $slug] + (!empty($torna) ? ['torna' => $torna] : []))) ?>" rel="nofollow" title="Continua con <?= e($nome) ?>" aria-label="Continua con <?= e($nome) ?>">
            <?php if ($slug === 'disqus'): ?>
                <span class="wp-social-lettera" aria-hidden="true">D</span><?php /* Disqus non ha un'icona nel set: si usa la sua «D» */ ?>
            <?php else: ?>
                <i class="bi bi-<?= e($icone[$slug] ?? $slug) ?>" aria-hidden="true"></i>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</div>
