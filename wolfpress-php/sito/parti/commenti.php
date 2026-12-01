<?php
/**
 * Commenti sotto un articolo. Per commentare bisogna accedere: chi non è collegato
 * vede i pulsanti di accesso e, dopo l'accesso, torna a questo articolo.
 * Variabili: $articolo, $commenti, $utente, $social, $modera.
 */
?>
<section class="wp-commenti" id="commenti" aria-labelledby="titolo-commenti">
    <div class="wp-titolo-sezione">
        <h2 id="titolo-commenti">Commenti <span class="wp-conta"><?= count($commenti) ?></span></h2>
    </div>

    <?php if ($utente): ?>
        <form class="wp-commento-modulo" method="post" action="<?= e(url('notizie/commenta')) ?>">
            <?= Csrf::campo() ?>
            <input type="hidden" name="slug" value="<?= e($articolo['slug']) ?>">
            <span class="wp-avatar" aria-hidden="true"><?= e(iniziali($utente['nome'])) ?></span>
            <div>
                <label class="form-label" for="testo-commento">Scrivi un commento come <?= e($utente['nome']) ?></label>
                <textarea class="form-control" id="testo-commento" name="testo" rows="3" minlength="<?= Commento::MINIMO ?>" maxlength="<?= Commento::MASSIMO ?>" required></textarea>
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2">
                    <small class="form-text m-0">Solo testo, al massimo <?= e(numero(Commento::MASSIMO)) ?> caratteri. Resta sul tema e rispetta gli altri.</small>
                    <button class="btn btn-wp" type="submit"><i class="bi bi-send" aria-hidden="true"></i> Pubblica</button>
                </div>
            </div>
        </form>
    <?php else: ?>
        <div class="wp-commento-accesso">
            <h3><i class="bi bi-lock" aria-hidden="true"></i> Accedi per commentare</h3>
            <p>Per scrivere un commento serve un account: scegli come entrare. Dopo l'accesso torni a questo articolo.</p>
            <?php View::parziale('social', ['social' => $social, 'torna' => $articolo['slug']]); ?>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-wp" href="<?= e(url('account/accedi', ['torna' => $articolo['slug']])) ?>"><i class="bi bi-envelope" aria-hidden="true"></i> Accedi con email e password</a>
                <a class="btn btn-wp-bordo" href="<?= e(url('account/registrati')) ?>">Crea un account</a>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!$commenti): ?>
        <p class="wp-sottotitolo mt-3 mb-0">Ancora nessun commento: il primo può essere il tuo.</p>
    <?php endif; ?>
    <ol class="wp-commenti-elenco">
        <?php foreach ($commenti as $commento): ?>
            <li class="wp-commento" id="commento-<?= e($commento['id']) ?>">
                <span class="wp-avatar" aria-hidden="true"><?= e(iniziali($commento['autore'])) ?></span>
                <div>
                    <p class="wp-commento-testa">
                        <strong><?= e($commento['autore']) ?></strong>
                        <?php if ($commento['redazione']): ?><span class="wp-badge">Redazione</span><?php endif; ?>
                        <small><time datetime="<?= e($commento['data']) ?>"><?= e(data_it($commento['data'])) ?>, <?= e($commento['ora']) ?></time></small>
                    </p>
                    <?= paragrafi($commento['testo']) ?>
                    <?php $mio = $utente && $utente['id'] === $commento['autore_id']; ?>
                    <?php if ($mio || $modera): ?>
                        <form method="post" action="<?= e(url($mio ? 'notizie/elimina-commento' : 'notizie/nascondi-commento')) ?>">
                            <?= Csrf::campo() ?>
                            <input type="hidden" name="id" value="<?= e($commento['id']) ?>">
                            <button class="wp-commento-azione" type="submit"><?= $mio ? 'Elimina il mio commento' : 'Nascondi (moderazione)' ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>
</section>
