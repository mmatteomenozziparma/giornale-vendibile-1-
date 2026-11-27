<?php
/**
 * I miei dati: scaricare i propri dati personali e, per i politici, cancellare l'account.
 */
require_once __DIR__ . '/avvio.php';
extract(pagina(__FILE__));               // dati preparati dal controller (cartella controllers/)
require __DIR__ . '/header.php';
require __DIR__ . '/menu.php';
?>
<section class="wp-intestazione">
    <span class="wp-occhiello">Privacy</span>
    <h1>I miei dati</h1>
    <p class="wp-intro">Qui puoi avere una copia di tutti i dati personali che conserviamo sul tuo account<?= $cancellabile ? ' e cancellare l\'account' : '' ?>.</p>
</section>

<div class="row g-3 align-items-start">
    <div class="col-xl-6">
        <section class="wp-scheda mb-3" id="scarica">
            <h2>Scarica i miei dati</h2>
            <p>Ricevi un file con il tuo profilo, i contenuti che hai scritto, i ticket, gli eventi e le altre informazioni legate al tuo account. È un file JSON: si apre con qualunque editor di testo.</p>
            <p class="wp-sottotitolo">La password non è inclusa: la conserviamo solo come impronta non reversibile.</p>
            <form method="post" action="<?= e(url('dati/scarica')) ?>" data-spa="off">
                <?= Csrf::campo() ?>
                <button class="btn btn-wp" type="submit"><i class="bi bi-download" aria-hidden="true"></i> Scarica i miei dati</button>
            </form>
        </section>

        <section class="wp-scheda">
            <h2>Per quanto tempo li conserviamo</h2>
            <ul class="mb-0">
                <li>Account di lettori e politici non usati da <?= (int) $mesiInattivita ?> mesi: avviso per email, poi cancellazione.</li>
                <li>Ticket di assistenza risolti o chiusi: cancellati dopo <?= (int) $mesiTicket ?> mesi.</li>
                <li>Ricevute di donazioni e abbonamenti: conservate per gli obblighi di legge, senza altri dati.</li>
            </ul>
        </section>
    </div>

    <div class="col-xl-6">
        <section class="wp-scheda" id="cancella">
            <h2>Cancella il mio account</h2>
            <?php if ($cancellabile): ?>
                <p>Vengono cancellati subito e in modo definitivo: il tuo profilo e la scheda pubblica, i tuoi articoli, gli eventi che organizzi da solo, inviti, partecipazioni e ticket. Chi ti segue non riceverà più nulla.</p>
                <p class="wp-sottotitolo">Se hai ricevuto donazioni o hai un fascicolo in Atlante Civico, quelle registrazioni restano per obbligo di legge ma senza il tuo nome, la tua email e il tuo profilo.</p>
                <form method="post" action="<?= e(url('dati/elimina')) ?>" data-conferma="Cancellare definitivamente il tuo account? L'operazione non si può annullare.">
                    <?= Csrf::campo() ?>
                    <div class="mb-3">
                        <label class="form-label" for="password">Conferma con la tua password</label>
                        <input class="form-control" type="password" id="password" name="password" maxlength="128" autocomplete="current-password" required>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="conferma" name="conferma" value="1" required>
                        <label class="form-check-label" for="conferma">Ho capito che la cancellazione è definitiva.</label>
                    </div>
                    <button class="btn btn-wp-bordo" type="submit">Cancella il mio account</button>
                </form>
            <?php else: ?>
                <p class="mb-0">Il tuo account gestisce dati di una redazione o del servizio: per cancellarlo scrivi all'assistenza, che lo farà dopo aver sistemato i contenuti collegati (testate, articoli, ticket).</p>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
