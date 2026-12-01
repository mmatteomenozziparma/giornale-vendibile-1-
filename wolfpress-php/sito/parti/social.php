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
$icone = ['x' => 'twitter-x', 'disqus' => 'chat-dots'];
?>
<div class="wp-social">
    <?php foreach ($social as $slug => $nome): ?>
        <a class="wp-social-pulsante wp-social-<?= e($slug) ?>" href="<?= e(url('social/avvia', ['fornitore' => $slug] + (!empty($torna) ? ['torna' => $torna] : []))) ?>" rel="nofollow">
            <i class="bi bi-<?= e($icone[$slug] ?? $slug) ?>" aria-hidden="true"></i> Continua con <?= e($nome) ?>
        </a>
    <?php endforeach; ?>
</div>
