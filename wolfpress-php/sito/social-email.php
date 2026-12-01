<?php
/**
 * Ultimo passo della registrazione con un fornitore che non comunica l'email (per esempio X).
 */
require_once __DIR__ . '/avvio.php';
extract(pagina(__FILE__));               // dati preparati dal controller (cartella controllers/)
require __DIR__ . '/header.php';
require __DIR__ . '/menu.php';
?>
<header class="wp-intestazione-pagina">
    <span class="wp-occhiello">Area lettori</span>
    <h1>Manca solo la tua email</h1>
    <p><?= e($fornitore) ?> ti ha riconosciuto, ma non ci comunica il tuo indirizzo. Ci serve per confermare l'account e per fartelo recuperare: ti invieremo un link da aprire.</p>
</header>
<div class="row">
    <div class="col-lg-6">
        <form class="wp-scheda" method="post" action="<?= e(url('social/completa')) ?>">
            <?= Csrf::campo() ?>
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input class="form-control" type="email" id="email" name="email" maxlength="254" autocomplete="email" required>
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="privacy" name="privacy" value="1" required>
                <label class="form-check-label" for="privacy">Ho letto e accetto l'<a href="<?= e(url('pagine/privacy')) ?>" target="_blank" rel="noopener">informativa sulla privacy</a>.</label>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-3">
                <button class="btn btn-wp" type="submit">Completa la registrazione</button>
                <a href="<?= e(url('account/accedi')) ?>">Annulla</a>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
