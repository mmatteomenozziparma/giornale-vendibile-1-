<?php
/**
 * Pulsanti «Continua con...» per i fornitori configurati nel file .env.
 * Variabili: $social (['google' => 'Google', ...]), $collegati (facoltativa: fornitori già collegati, da non mostrare).
 */
$social = array_diff_key($social, array_flip($collegati ?? []));
if (!$social) {
    return;
}
?>
<div class="wp-social">
    <?php foreach ($social as $slug => $nome): ?>
        <a class="wp-social-pulsante wp-social-<?= e($slug) ?>" href="<?= e(url('social/avvia', ['fornitore' => $slug])) ?>" rel="nofollow">
            <i class="bi bi-<?= e($slug) ?>" aria-hidden="true"></i> Continua con <?= e($nome) ?>
        </a>
    <?php endforeach; ?>
</div>
