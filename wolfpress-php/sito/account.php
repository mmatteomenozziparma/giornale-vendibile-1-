<?php
/**
 * Account del lettore: iscrizioni, abbonamenti, donazioni, eventi.
 */
require_once __DIR__ . '/avvio.php';
extract(pagina(__FILE__));               // dati preparati dal controller (cartella controllers/)
require __DIR__ . '/header.php';
require __DIR__ . '/menu.php';
?>
<?php
/** Riepilogo dell'account collegato: iscrizioni, abbonamenti e donazioni del lettore. */
$euro = static fn ($centesimi): string => '€ ' . number_format((int) $centesimi / 100, 2, ',', '.');
?>
<header class="wp-intestazione-pagina">
    <span class="wp-occhiello"><?= e(Auth::etichettaRuolo()) ?></span>
    <h1><?= e($utente['nome']) ?></h1>
    <p><?= e($utente['email']) ?></p>
</header>

<?php if (!$lettore): ?>
    <section class="wp-scheda">
        <p>Sei collegato con un account del portale.</p>
        <a class="btn btn-wp" href="<?= e(url_portale('home')) ?>">Vai al portale</a>
    </section>
<?php else: ?>
    <div class="row g-3">
        <div class="col-lg-4">
            <section class="wp-scheda h-100">
                <h2>Segui</h2>
                <?php if (!$iscrizioni): ?>
                    <p class="mb-0">Non segui ancora nessuno. Apri una <a href="<?= e(url('testate')) ?>">testata</a> o la scheda di un <a href="<?= e(url('politica')) ?>">politico</a>.</p>
                <?php else: ?>
                    <ul class="list-unstyled mb-0" id="iscrizioni">
                        <?php foreach ($iscrizioni as $i): ?>
                            <li class="mb-2">
                                <a class="fw-bold" href="<?= e(url('sostieni', $i['testata'] !== null ? ['testata' => $i['testata']] : ['politico' => $i['politico']])) ?>"><?= e($i['nome']) ?></a>
                                <form class="d-flex flex-wrap align-items-center gap-2 mt-1" method="post" action="<?= e(url('account/newsletter')) ?>">
                                    <?= Csrf::campo() ?>
                                    <input type="hidden" name="iscrizione" value="<?= e($i['id']) ?>">
                                    <?php if ((int) $i['newsletter'] === 1): ?>
                                        <span class="wp-sottotitolo">Newsletter attiva</span>
                                        <button class="btn btn-wp-bordo btn-sm" type="submit" name="attiva" value="0">Revoca il consenso</button>
                                    <?php else: ?>
                                        <button class="btn btn-wp-bordo btn-sm" type="submit" name="attiva" value="1">Voglio la newsletter</button>
                                    <?php endif; ?>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="form-text mb-0">Il consenso alla newsletter vale <?= (int) $mesiNewsletter ?> mesi, poi va rinnovato.</p>
                <?php endif; ?>
            </section>
        </div>
        <div class="col-lg-4">
            <section class="wp-scheda h-100">
                <h2>Abbonamenti</h2>
                <?php if (!$abbonamenti): ?>
                    <p class="mb-0">Nessun abbonamento.</p>
                <?php else: ?>
                    <ul class="mb-0">
                        <?php foreach ($abbonamenti as $a): ?>
                            <li><strong><?= e($a['nome']) ?></strong> · <?= e($a['piano']) ?>, <?= e($euro($a['importo_centesimi'])) ?> · <?= e($a['stato']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>
        <div class="col-lg-4">
            <section class="wp-scheda h-100">
                <h2>Donazioni</h2>
                <?php if (!$donazioni): ?>
                    <p class="mb-0">Nessuna donazione confermata.</p>
                <?php else: ?>
                    <ul class="mb-0">
                        <?php foreach ($donazioni as $d): ?>
                            <li><?= e($euro($d['importo_centesimi'])) ?> a <strong><?= e($d['nome']) ?></strong> · <?= e(data_it(ora_locale($d['pagata_il'], 'Y-m-d'))) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>
    </div>
    <section class="wp-scheda mt-3">
        <h2>Eventi a cui partecipi</h2>
        <?php if (!$eventi): ?>
            <p class="mb-0">Nessuno. Guarda i <a href="<?= e(url('eventi')) ?>">prossimi eventi</a>.</p>
        <?php else: ?>
            <ul class="mb-0">
                <?php foreach ($eventi as $ev): ?>
                    <li><a href="<?= e(url('eventi', [], 'evento-' . $ev['id'])) ?>"><?= e($ev['titolo']) ?></a> · <?= e(data_it($ev['data'])) ?><?= $ev['luogo'] !== '' ? ' · ' . e($ev['luogo']) : '' ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php endif; ?>

<section class="wp-scheda mt-3" id="privacy">
    <span class="wp-occhiello">Privacy</span>
    <h2>I tuoi dati</h2>
    <div class="row g-4">
        <div class="col-lg-6">
            <h3 class="h6">Scarica i miei dati</h3>
            <p>Una copia di tutto ciò che conserviamo sul tuo account: profilo, iscrizioni, abbonamenti, donazioni, eventi e ticket. È un file JSON, si apre con qualunque editor di testo.</p>
            <form method="post" action="<?= e(url('account/scarica-dati')) ?>">
                <?= Csrf::campo() ?>
                <button class="btn btn-wp" type="submit"><i class="bi bi-download" aria-hidden="true"></i> Scarica i miei dati</button>
            </form>
            <p class="form-text mt-2 mb-0">Un account non usato da <?= (int) $mesiInattivita ?> mesi viene cancellato, dopo un avviso per email.</p>
        </div>
        <?php if ($lettore): ?>
            <div class="col-lg-6">
                <h3 class="h6">Cancella il mio account</h3>
                <p>Cancelliamo subito profilo, iscrizioni, partecipazioni agli eventi e ticket. Gli abbonamenti attivi vengono disdetti. Le ricevute dei pagamenti restano per obbligo di legge, ma senza il tuo nome e la tua email.</p>
                <form method="post" action="<?= e(url('account/elimina')) ?>">
                    <?= Csrf::campo() ?>
                    <div class="mb-2">
                        <?php if ($senzaPassword): ?>
                            <label class="form-label" for="password-cancella">Per confermare scrivi ELIMINA</label>
                            <input class="form-control" type="text" id="password-cancella" name="password" maxlength="20" autocomplete="off" required>
                        <?php else: ?>
                            <label class="form-label" for="password-cancella">Conferma con la tua password</label>
                            <input class="form-control" type="password" id="password-cancella" name="password" maxlength="128" autocomplete="current-password" required>
                        <?php endif; ?>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="conferma-cancella" name="conferma" value="1" required>
                        <label class="form-check-label" for="conferma-cancella">Ho capito che la cancellazione è definitiva.</label>
                    </div>
                    <button class="btn btn-wp-bordo" type="submit">Cancella il mio account</button>
                </form>
            </div>
        <?php else: ?>
            <div class="col-lg-6">
                <h3 class="h6">Cancellare l'account</h3>
                <p class="mb-0">Per gli account del portale la cancellazione si chiede da <a href="<?= e(url_portale('dati')) ?>">«I miei dati»</a> nel portale.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($lettore && ($social || $collegati)): ?>
    <section class="wp-scheda mt-3" id="accesso">
        <h2>Come accedi</h2>
        <p><?= $senzaPassword ? 'Non hai ancora una password: per sceglierne una usa «Password dimenticata» dalla pagina di accesso.' : 'Accedi con email e password.' ?></p>
        <?php foreach ($collegati as $c): ?>
            <form class="d-flex flex-wrap align-items-center gap-2 mb-2" method="post" action="<?= e(url('social/scollega')) ?>">
                <?= Csrf::campo() ?>
                <input type="hidden" name="fornitore" value="<?= e($c['fornitore']) ?>">
                <span><i class="bi bi-<?= e($c['fornitore']) ?>" aria-hidden="true"></i> <strong><?= e($c['nome']) ?></strong> · collegato il <?= e(data_it(ora_locale($c['creato_il'], 'Y-m-d'))) ?></span>
                <button class="btn btn-wp-bordo btn-sm" type="submit">Scollega <span class="visually-hidden"><?= e($c['nome']) ?></span></button>
            </form>
        <?php endforeach; ?>
        <?php if (array_diff_key($social, array_flip(array_column($collegati, 'fornitore')))): ?>
            <h3 class="h6 mt-3">Aggiungi un altro modo di accedere</h3>
            <?php View::parziale('social', ['social' => $social, 'collegati' => array_column($collegati, 'fornitore')]); ?>
        <?php endif; ?>
    </section>
<?php endif; ?>

<form class="mt-3" method="post" action="<?= e(url('account/esci')) ?>">
    <?= Csrf::campo() ?>
    <button class="btn btn-wp-bordo" type="submit">Esci</button>
</form>
<?php require __DIR__ . '/footer.php'; ?>
