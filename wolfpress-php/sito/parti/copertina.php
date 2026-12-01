<?php
/**
 * Copertina di un articolo: l'immagine caricata dalla redazione oppure, se manca,
 * un riquadro disegnato con il colore e l'icona della sezione.
 * Variabili: $articolo, $pigra (facoltativa, false per l'immagine in cima alla pagina).
 */
$icone = ['Politica' => 'bank', 'Territorio' => 'geo-alt', 'Lavoro' => 'briefcase', 'Cultura' => 'palette', 'Sport' => 'trophy', 'Tecnologia' => 'cpu', 'Attualità' => 'newspaper', 'Economia' => 'graph-up-arrow'];
?>
<?php if ($articolo['copertina'] !== ''): ?>
    <img class="wp-cover" src="<?= e(url('media/copertina', ['f' => $articolo['copertina']])) ?>" alt=""<?= ($pigra ?? true) ? ' loading="lazy"' : '' ?> decoding="async">
<?php else: ?>
    <span class="wp-cover wp-cover-finta wp-tinta-<?= abs(crc32($articolo['sezione'])) % 6 ?>" aria-hidden="true"><i class="bi bi-<?= e($icone[$articolo['sezione']] ?? 'newspaper') ?>"></i></span>
<?php endif; ?>
