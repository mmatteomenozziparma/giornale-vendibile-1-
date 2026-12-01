<?php
/**
 * PRIVACY: i diritti delle persone sui propri dati e le scadenze di conservazione.
 *
 *  - esporta()        «Scarica i miei dati»: tutto ciò che il sistema conserva su un account
 *  - elimina()        cancellazione dell'account di un lettore o di un politico
 *  - newsletter()     consenso (con data) e revoca della newsletter
 *  - manutenzione()   pulizie automatiche: account mai confermati, account inattivi,
 *                     ticket chiusi e consensi alla newsletter scaduti, dati tecnici vecchi
 *
 * Ogni operazione finisce in "registro_privacy" (solo metadati) per poter dimostrare
 * che cosa è stato fatto e quando.
 *
 * Che cosa NON si cancella: i dati che la legge impone di conservare (donazioni e
 * abbonamenti pagati, documenti dei fascicoli). In quel caso l'account resta in
 * forma ANONIMA: senza nome, email, password né profilo.
 *
 * I tempi di conservazione sono in .env (vedi .env.example): vanno decisi dal
 * titolare del trattamento e riportati nell'informativa.
 */
declare(strict_types=1);

final class Privacy
{
    /** Tipi di account che si possono cancellare da qui. Gli altri gestiscono dati di una redazione o del fornitore. */
    public const CANCELLABILI = ['user', 'politico'];

    public static function giorni(string $nome, int $predefinito): int
    {
        $valore = Config::get($nome);
        return ctype_digit($valore) && (int) $valore > 0 ? (int) $valore : $predefinito;
    }

    public static function registra(?int $generalitaId, string $azione, string $origine, string $dettaglio = ''): void
    {
        Database::inserisci('registro_privacy', [
            'generalita_id' => $generalitaId,
            'azione' => $azione,
            'origine' => $origine,
            'dettaglio' => $dettaglio !== '' ? mb_substr($dettaglio, 0, 255) : null,
        ]);
    }

    // ============================================================
    // Scarica i miei dati
    // ============================================================

    /** Tutti i dati personali conservati sull'account, pronti per essere scaricati (JSON). */
    public static function esporta(array $account): array
    {
        Account::limita('esportazione', 5, 60);
        Account::segna('esportazione');
        $gid = (int) $account['id'];
        $pid = Account::profiloId($account);
        $tipo = $account['tipo'];
        $profilo = $account['profilo'];
        unset($profilo['generalita_id']);
        if (isset($profilo['dati'])) {
            $profilo['dati'] = json_decode((string) $profilo['dati'], true);
        }

        $dati = [
            'informazioni' => [
                'esportato_il' => gmdate('c'),
                'servizio' => Config::get('MAIL_NOME_MITTENTE', 'Il Torrente'),
                'nota' => 'Questo file contiene i dati personali associati al tuo account. Le date sono in UTC. La password non è inclusa: è conservata solo come impronta non reversibile.',
            ],
            'account' => [
                'tipo' => $tipo,
                'nome' => $account['nome'],
                'cognome' => $account['cognome'],
                'email' => Cifratura::decifra($account['email_cifrata']),
                'telefono' => $account['telefono_cifrato'] !== null ? Cifratura::decifra($account['telefono_cifrato']) : null,
                'stato' => $account['stato'],
                'registrato_il' => $account['creato_il'],
                'email_verificata_il' => $account['email_verificata_il'],
                'consenso_privacy_il' => $account['consenso_privacy_il'],
                'ultimo_accesso_il' => $account['ultimo_accesso_il'],
            ],
            'profilo' => $profilo,
            'accessi_con_account_esterni' => Database::righe('SELECT fornitore, creato_il AS collegato_il FROM identita_social WHERE generalita_id = ? ORDER BY id', [$gid]),
            'ticket' => array_map(static function (array $t): array {
                $t['messaggi'] = Database::righe(
                    "SELECT m.testo, m.creato_il, IF(m.autore_id = ?, 'io', 'assistenza') AS autore FROM ticket_messaggi m WHERE m.ticket_id = ? ORDER BY m.id",
                    [$t['aperto_da'], $t['id']]
                );
                unset($t['id'], $t['aperto_da']);
                return $t;
            }, Database::righe('SELECT id, aperto_da, codice, oggetto, descrizione, priorita, stato, creato_il, chiuso_il FROM ticket WHERE aperto_da = ? ORDER BY id', [$gid])),
            'commenti' => Database::righe('SELECT a.titolo AS articolo, c.testo, c.stato, c.creato_il FROM commenti_articoli c JOIN articoli_giornali a ON a.id = c.articolo_id WHERE c.generalita_id = ? ORDER BY c.id', [$gid]),
            'eventi_creati' => Database::righe('SELECT titolo, descrizione, luogo, inizio, fine, pubblico, stato, creato_il FROM eventi WHERE creato_da = ? ORDER BY inizio', [$gid]),
            'messaggi_chat_redazione' => Database::righe('SELECT canale, testo, creato_il FROM messaggi_redazione WHERE autore_id = ? ORDER BY id', [$gid]),
            'mandati_atlante_civico' => Database::righe(
                'SELECT c.denominazione AS cliente, r.ruolo, r.creato_il, r.verificato_il, r.revocato_il
                 FROM referenti_clienti_atlante r JOIN clienti_atlante c ON c.id = r.cliente_id WHERE r.generalita_id = ? ORDER BY r.id',
                [$gid]
            ),
        ];

        $destinatario = "COALESCE(j.nome, TRIM(CONCAT(gp.nome, ' ', COALESCE(gp.cognome, ''))))";
        $unioni = 'LEFT JOIN giornali j ON j.id = x.giornale_id LEFT JOIN politici p ON p.id = x.politico_id LEFT JOIN generalita gp ON gp.id = p.generalita_id';
        if ($tipo === 'user') {
            $dati['iscrizioni'] = Database::righe("SELECT $destinatario AS segui, x.newsletter, x.newsletter_consenso_il, x.creato_il FROM iscrizioni x $unioni WHERE x.user_id = ? ORDER BY x.id", [$pid]);
            $dati['abbonamenti'] = Database::righe('SELECT j.nome AS giornale, x.piano, x.importo_centesimi, x.valuta, x.stato, x.inizio_il, x.scade_il, x.creato_il FROM abbonamenti x JOIN giornali j ON j.id = x.giornale_id WHERE x.user_id = ? ORDER BY x.id', [$pid]);
            $dati['donazioni'] = Database::righe("SELECT $destinatario AS destinatario, x.importo_centesimi, x.valuta, x.messaggio, x.stato, x.pagata_il, x.creato_il FROM donazioni x $unioni WHERE x.user_id = ? ORDER BY x.id", [$pid]);
        }
        $colonna = ['user' => 'user_id', 'politico' => 'politico_id', 'giornalista' => 'giornalista_id'][$tipo] ?? null;
        if ($colonna !== null) {
            $dati['eventi_a_cui_partecipo'] = Database::righe("SELECT e.titolo, e.inizio, e.luogo, x.creato_il AS registrato_il FROM eventi_partecipanti x JOIN eventi e ON e.id = x.evento_id WHERE x.`$colonna` = ? ORDER BY e.inizio", [$pid]);
        }
        if ($colonna !== null && $colonna !== 'user_id') {
            $dati['inviti_ricevuti'] = Database::righe("SELECT e.titolo, e.inizio, x.stato, x.invitato_il, x.risposto_il FROM eventi_invitati x JOIN eventi e ON e.id = x.evento_id WHERE x.`$colonna` = ? ORDER BY e.inizio", [$pid]);
        }
        if ($tipo === 'politico') {
            $dati['articoli'] = Database::righe('SELECT titolo, categoria, sommario, corpo, stato, pubblicato_il, creato_il FROM articoli_politici WHERE politico_id = ? ORDER BY id', [$pid]);
            $dati['eventi_organizzati'] = Database::righe('SELECT e.titolo, e.inizio, e.luogo, o.confermato FROM eventi_organizzatori o JOIN eventi e ON e.id = o.evento_id WHERE o.politico_id = ? ORDER BY e.inizio', [$pid]);
            $dati['donazioni_ricevute'] = Database::righe("SELECT importo_centesimi, valuta, stato, pagata_il FROM donazioni WHERE politico_id = ? AND stato = 'pagata' ORDER BY id", [$pid]);
        }
        if ($tipo === 'giornalista') {
            $dati['articoli'] = Database::righe('SELECT titolo, sezione, sommario, corpo, stato, pubblicato_il, creato_il FROM articoli_giornali WHERE giornalista_id = ? ORDER BY id', [$pid]);
        }
        if ($tipo === 'editore') {
            $dati['testate'] = Database::righe('SELECT nome, slug, descrizione, dominio, stato, creato_il FROM giornali WHERE editore_id = ? ORDER BY id', [$pid]);
        }
        self::registra($gid, 'esportazione', 'utente');
        return $dati;
    }

    // ============================================================
    // Newsletter: consenso con data e revoca
    // ============================================================

    /** Il lettore accende o spegne la newsletter di una sua iscrizione. Il consenso ha una data e scade. */
    public static function newsletter(array $account, int $iscrizioneId, bool $attiva): void
    {
        if ($account['tipo'] !== 'user') {
            throw new ErroreApi('Solo i lettori hanno iscrizioni.', 403);
        }
        $fatto = Database::esegui(
            'UPDATE iscrizioni SET newsletter = ?, newsletter_consenso_il = ? WHERE id = ? AND user_id = ?',
            [$attiva ? 1 : 0, $attiva ? gmdate('Y-m-d H:i:s') : null, $iscrizioneId, Account::profiloId($account)]
        )->rowCount();
        if ($fatto === 0 && Database::valore('SELECT 1 FROM iscrizioni WHERE id = ? AND user_id = ?', [$iscrizioneId, Account::profiloId($account)]) === null) {
            throw new ErroreApi('Iscrizione non trovata.', 404);
        }
        self::registra((int) $account['id'], $attiva ? 'consenso_newsletter' : 'revoca_newsletter', 'utente');
    }

    // ============================================================
    // Cancellazione dell'account
    // ============================================================

    /** Il titolare dell'account lo cancella, confermando con la password. */
    public static function eliminaMio(array $account, string $password): string
    {
        Account::limita('cancellazione', 5, 60);
        // Chi è entrato solo con Google, Microsoft, Apple o Facebook non ha una password: conferma scrivendo ELIMINA.
        $confermato = $account['password_hash'] === null
            ? hash_equals('ELIMINA', trim($password))
            : Cifratura::verificaPassword($password, (string) $account['password_hash']);
        if (!$confermato) {
            Account::segna('cancellazione');
            throw new ErroreApi($account['password_hash'] === null ? 'Per confermare scrivi ELIMINA: l\'account non è stato cancellato.' : 'Password non corretta: l\'account non è stato cancellato.', 403);
        }
        return self::elimina((int) $account['id'], 'utente');
    }

    /**
     * Cancella un account (lettore o politico) e i dati personali collegati.
     * Restituisce "cancellato" se non resta nulla, "anonimizzato" se la riga
     * rimane, vuota, perché legata a dati da conservare (pagamenti, fascicoli).
     * $origine: "utente", "staff" (su richiesta dell'interessato) o "automatica" (inattività).
     */
    public static function elimina(int $generalitaId, string $origine): string
    {
        $account = Database::riga('SELECT * FROM generalita WHERE id = ? AND eliminato_il IS NULL', [$generalitaId]);
        if ($account === null || !in_array($account['tipo'], self::CANCELLABILI, true)) {
            throw new ErroreApi('Questo account non si può cancellare da qui: contatta l\'assistenza.', 409);
        }
        $email = Cifratura::decifra($account['email_cifrata']);
        $nome = $account['nome'];
        $tipo = $account['tipo'];
        $pid = (int) Database::valore('SELECT id FROM `' . Account::TABELLE[$tipo] . '` WHERE generalita_id = ?', [$generalitaId]);

        // Gli abbonamenti attivi si disdicono prima su Stripe: se non riesce ci si ferma, per non lasciare addebiti senza account.
        if ($tipo === 'user') {
            foreach (Database::righe("SELECT id, stripe_subscription_id FROM abbonamenti WHERE user_id = ? AND stato IN ('attivo','insoluto')", [$pid]) as $a) {
                if ($a['stripe_subscription_id'] !== null) {
                    Stripe::annullaAbbonamento($a['stripe_subscription_id']);
                }
                Database::esegui("UPDATE abbonamenti SET stato = 'annullato' WHERE id = ?", [$a['id']]);
            }
        }

        $esito = Database::transazione(static function () use ($generalitaId, $pid, $tipo): string {
            if ($tipo === 'user') {
                Database::esegui('DELETE FROM eventi_partecipanti WHERE user_id = ?', [$pid]);
                Database::esegui('DELETE FROM iscrizioni WHERE user_id = ?', [$pid]);
                // Le donazioni pagate si conservano per obbligo di legge, ma senza legame con la persona.
                Database::esegui('UPDATE donazioni SET user_id = NULL, messaggio = NULL WHERE user_id = ?', [$pid]);
                Database::esegui("DELETE FROM abbonamenti WHERE user_id = ? AND stato = 'in_attesa'", [$pid]);
                Database::esegui('UPDATE `user` SET nickname = NULL, citta = NULL WHERE id = ?', [$pid]);
            } else {
                Database::esegui('DELETE FROM articoli_politici WHERE politico_id = ?', [$pid]);
                Database::esegui('DELETE FROM iscrizioni WHERE politico_id = ?', [$pid]);
                Database::esegui('DELETE FROM eventi_invitati WHERE politico_id = ?', [$pid]);
                Database::esegui('DELETE FROM eventi_partecipanti WHERE politico_id = ?', [$pid]);
                $suoi = array_column(Database::righe('SELECT evento_id FROM eventi_organizzatori WHERE politico_id = ?', [$pid]), 'evento_id');
                Database::esegui('DELETE FROM eventi_organizzatori WHERE politico_id = ?', [$pid]);
                // I suoi eventi rimasti senza organizzatori spariscono; quelli co-organizzati passano all'altro organizzatore.
                foreach ($suoi as $evento) {
                    if (Database::valore('SELECT 1 FROM eventi_organizzatori WHERE evento_id = ? LIMIT 1', [$evento]) === null) {
                        Database::esegui('DELETE FROM eventi WHERE id = ?', [$evento]);
                    }
                }
                foreach (Database::righe('SELECT id FROM eventi WHERE creato_da = ?', [$generalitaId]) as $e) {
                    $altro = Database::valore(
                        'SELECT COALESCE(p.generalita_id, ed.generalita_id) FROM eventi_organizzatori o
                         LEFT JOIN politici p ON p.id = o.politico_id
                         LEFT JOIN giornali j ON j.id = o.giornale_id LEFT JOIN editori ed ON ed.id = j.editore_id
                         WHERE o.evento_id = ? ORDER BY o.confermato DESC, o.id LIMIT 1',
                        [$e['id']]
                    );
                    Database::esegui('UPDATE eventi SET creato_da = ? WHERE id = ?', [$altro, $e['id']]);
                }
                Database::esegui('UPDATE siti_atlante SET politico_id = NULL WHERE politico_id = ?', [$pid]);
                Database::esegui(
                    "UPDATE politici SET slug = ?, partito = NULL, carica = NULL, territorio = NULL, biografia = NULL, dati = NULL WHERE id = ?",
                    ['eliminato-' . bin2hex(random_bytes(6)), $pid]
                );
            }
            // Comune ai due tipi.
            Database::esegui('DELETE FROM ticket WHERE aperto_da = ?', [$generalitaId]);
            Database::esegui('DELETE FROM ticket_messaggi WHERE autore_id = ?', [$generalitaId]);
            Database::esegui("UPDATE messaggi_redazione SET autore = 'Account eliminato', autore_id = NULL WHERE autore_id = ?", [$generalitaId]);
            Database::esegui('UPDATE referenti_clienti_atlante SET revocato_il = COALESCE(revocato_il, NOW()) WHERE generalita_id = ?', [$generalitaId]);
            Database::esegui('UPDATE clienti_atlante SET rappresentante_id = NULL WHERE rappresentante_id = ?', [$generalitaId]);
            Database::esegui('DELETE FROM token_email WHERE generalita_id = ?', [$generalitaId]);
            Database::esegui('DELETE FROM identita_social WHERE generalita_id = ?', [$generalitaId]);
            Database::esegui('DELETE FROM commenti_articoli WHERE generalita_id = ?', [$generalitaId]);

            // Prima si svuota la riga (così, comunque vada, non restano dati personali)...
            Database::esegui(
                "UPDATE generalita SET nome = 'Account eliminato', cognome = NULL, email_cifrata = ?, email_hash = ?, password_hash = NULL,
                        telefono_cifrato = NULL, stato = 'sospeso', accessi_falliti = 0, bloccato_fino = NULL, avviso_inattivita_il = NULL, eliminato_il = NOW()
                 WHERE id = ?",
                [Cifratura::cifra('eliminato'), hash('sha256', 'eliminato|' . $generalitaId . '|' . bin2hex(random_bytes(16))), $generalitaId]
            );
            // ...poi si prova a toglierla del tutto: se è legata a dati da conservare il database lo impedisce e resta anonima.
            try {
                Database::esegui('DELETE FROM generalita WHERE id = ?', [$generalitaId]);
                return 'cancellato';
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? 0) !== 1451) {
                    throw $e;
                }
                return 'anonimizzato';
            }
        });

        self::registra($esito === 'cancellato' ? null : $generalitaId, $esito === 'cancellato' ? 'cancellazione' : 'anonimizzazione', $origine, "tipo:$tipo");
        Mailer::accountEliminato($email, $nome, $origine === 'automatica');
        return $esito;
    }

    // ============================================================
    // Pulizie automatiche (bin/manutenzione.php, una volta al giorno)
    // ============================================================

    /**
     * Applica le scadenze di conservazione. Con $prova = true conta soltanto, senza modificare nulla.
     * Restituisce quante righe ha toccato (o toccherebbe) ogni regola.
     */
    public static function manutenzione(bool $prova = false): array
    {
        $esito = [];
        $nonVerificati = self::giorni('PRIVACY_NON_VERIFICATI_GIORNI', 7);
        $inattivita = self::giorni('PRIVACY_INATTIVITA_MESI', 24);
        $preavviso = self::giorni('PRIVACY_PREAVVISO_GIORNI', 30);
        $ticket = self::giorni('PRIVACY_TICKET_MESI', 24);
        $newsletter = self::giorni('PRIVACY_NEWSLETTER_MESI', 24);

        // 1. Registrazioni mai confermate: l'indirizzo non è verificato, non c'è motivo di tenerle.
        $righe = Database::righe("SELECT id FROM generalita WHERE stato = 'da_verificare' AND tipo <> 'giornale' AND creato_il < NOW() - INTERVAL ? DAY", [$nonVerificati]);
        $esito['registrazioni_mai_confermate'] = count($righe);
        foreach ($prova ? [] : $righe as $r) {
            Database::esegui('DELETE FROM generalita WHERE id = ?', [$r['id']]);
            self::registra(null, 'cancellazione_non_verificato', 'automatica');
        }

        // 2. Account inattivi (lettori e politici): prima un'email di avviso...
        $inattivi = "FROM generalita g WHERE g.tipo IN ('user','politico') AND g.stato = 'attivo' AND g.eliminato_il IS NULL
            AND COALESCE(g.ultimo_accesso_il, g.email_verificata_il, g.creato_il) < NOW() - INTERVAL ? MONTH
            AND NOT EXISTS (SELECT 1 FROM `user` u JOIN abbonamenti a ON a.user_id = u.id WHERE u.generalita_id = g.id AND a.stato IN ('attivo','insoluto'))";
        $righe = Database::righe("SELECT g.id, g.nome, g.tipo, g.email_cifrata $inattivi AND g.avviso_inattivita_il IS NULL", [$inattivita]);
        $esito['avvisi_di_inattivita'] = count($righe);
        foreach ($prova ? [] : $righe as $r) {
            // La data dell'avviso si salva solo se l'email è partita: altrimenti si riprova domani.
            if (Mailer::avvisoInattivita(Cifratura::decifra($r['email_cifrata']), $r['nome'], $preavviso, $r['tipo'])) {
                Database::esegui('UPDATE generalita SET avviso_inattivita_il = NOW() WHERE id = ?', [$r['id']]);
                self::registra((int) $r['id'], 'avviso_inattivita', 'automatica');
            }
        }

        // ...poi, se dopo il preavviso non hanno più fatto accesso, la cancellazione.
        $righe = Database::righe("SELECT g.id $inattivi AND g.avviso_inattivita_il < NOW() - INTERVAL ? DAY", [$inattivita, $preavviso]);
        $esito['account_inattivi_cancellati'] = count($righe);
        foreach ($prova ? [] : $righe as $r) {
            try {
                self::elimina((int) $r['id'], 'automatica');
                self::registra(null, 'cancellazione_inattivita', 'automatica');
            } catch (Throwable $e) {
                error_log('Cancellazione per inattività non riuscita: ' . $e->getMessage());
                $esito['account_inattivi_cancellati']--;
            }
        }

        // 3. Ticket risolti o chiusi da tempo (i messaggi spariscono insieme al ticket).
        $dove = "stato IN ('risolto','chiuso') AND COALESCE(chiuso_il, aggiornato_il) < NOW() - INTERVAL ? MONTH";
        $esito['ticket_scaduti'] = (int) Database::valore("SELECT COUNT(*) FROM ticket WHERE $dove", [$ticket]);
        if (!$prova && $esito['ticket_scaduti'] > 0) {
            Database::esegui("DELETE FROM ticket WHERE $dove", [$ticket]);
            self::registra(null, 'pulizia', 'automatica', "ticket:{$esito['ticket_scaduti']}");
        }

        // 4. Consensi alla newsletter scaduti o senza data: la newsletter si spegne, l'iscrizione resta.
        $dove = 'newsletter = 1 AND (newsletter_consenso_il IS NULL OR newsletter_consenso_il < NOW() - INTERVAL ? MONTH)';
        $esito['consensi_newsletter_scaduti'] = (int) Database::valore("SELECT COUNT(*) FROM iscrizioni WHERE $dove", [$newsletter]);
        if (!$prova && $esito['consensi_newsletter_scaduti'] > 0) {
            Database::esegui("UPDATE iscrizioni SET newsletter = 0, newsletter_consenso_il = NULL WHERE $dove", [$newsletter]);
            self::registra(null, 'pulizia', 'automatica', "newsletter:{$esito['consensi_newsletter_scaduti']}");
        }

        // 5. Dati tecnici che non servono più.
        $tecnici = [
            'token_scaduti' => ['token_email', 'scade_il < NOW() - INTERVAL 7 DAY'],
            'tentativi_vecchi' => ['tentativi', 'creato_il < NOW() - INTERVAL 1 DAY'],
            'eventi_stripe_vecchi' => ['stripe_eventi', 'ricevuto_il < NOW() - INTERVAL 90 DAY'],
            'pagamenti_mai_completati' => ['donazioni', "stato IN ('in_attesa','scaduta','fallita') AND creato_il < NOW() - INTERVAL 30 DAY"],
        ];
        foreach ($tecnici as $nome => [$tabella, $dove]) {
            $esito[$nome] = (int) Database::valore("SELECT COUNT(*) FROM `$tabella` WHERE $dove");
            if (!$prova && $esito[$nome] > 0) {
                Database::esegui("DELETE FROM `$tabella` WHERE $dove");
            }
        }
        return $esito;
    }
}
