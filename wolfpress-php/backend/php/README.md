# Il Torrente — backend PHP + SQL

Backend unico, dentro `wolfpress-php/backend/`, per i due front end di `wolfpress-php/` (**portale** e **sito**), in PHP 8.1+ senza librerie esterne, con database MySQL 8 / MariaDB 10.4+.

`wolfpress-php` carica direttamente le classi di `src/` (stesso database, stesso `.env`): per usarlo **non** serve pubblicare `public/`. L'intera cartella `backend/` è bloccata dal sito (`.htaccess` e `router.php` di `wolfpress-php`): le API JSON di `public/` servono solo ad altri client, per esempio un'app, e in quel caso vanno pubblicate su un indirizzo a parte che punti a `backend/php/public`.

```
wolfpress-php/backend/sql/schema.sql   tabelle del database
wolfpress-php/backend/php/src/         codice (non raggiungibile dal browser)
wolfpress-php/backend/php/bin/         comandi da terminale
wolfpress-php/backend/php/tests/       prova automatica completa
wolfpress-php/backend/php/public/      API JSON (facoltative, vedi sotto)
```

## Installazione

1. Creare il database: `mysql -u root -p < wolfpress-php/backend/sql/schema.sql`
2. Creare un utente del database con i soli permessi `SELECT, INSERT, UPDATE, DELETE` su `wolfpress.*`.
3. In `wolfpress-php/backend/php`: copiare `.env.example` in `.env`, eseguire `php bin/genera-chiavi.php` e incollare le quattro chiavi nel `.env`, poi compilare database, SMTP e Stripe.
4. Creare il primo tecnico: `php bin/crea-tecnico.php Nome Cognome email@esempio.it responsabile`
   Chi aveva già creato il database con la prima versione dello schema esegue invece `wolfpress-php/backend/sql/aggiornamento-wolfpress.sql`.
5. Avvio in locale: `php -S localhost:8090 -t public public/index.php`. In produzione puntare la radice del sito a `public/` e usare **solo HTTPS** (`APP_ENV=produzione`).

Servono le estensioni PHP `pdo_mysql`, `sodium`, `curl`, `mbstring`.

> **Conservare una copia delle chiavi fuori dal server.** Senza `CHIAVE_CIFRATURA` le email salvate non sono più leggibili; senza `PEPE_PASSWORD` nessuno riesce più ad accedere.

## Tabelle

| Tabella | Contenuto |
|---|---|
| `generalita` | anagrafica + credenziali; porta a `user`, `editori`, `politici`, `tecnici`, `giornalisti`, `giornali` |
| `user`, `editori`, `politici`, `tecnici`, `giornalisti` | profilo di ciascun tipo di account |
| `giornali` | testate, collegate all'editore e alla propria scheda in `generalita` |
| `articoli_giornali`, `articoli_politici` | articoli dei giornali e articoli dei politici |
| `eventi` + `eventi_organizzatori` / `eventi_invitati` / `eventi_partecipanti` | organizzatori: politico, giornale o entrambi · invitati: politici o giornalisti · partecipanti: politici, giornalisti o user |
| `iscrizioni` | uno user segue un giornale o un politico |
| `abbonamenti`, `donazioni`, `stripe_eventi` | pagamenti Stripe |
| `ticket`, `ticket_messaggi` | assistenza |
| `partiti`, `messaggi_redazione`, `letture_giornaliere` | schede dei partiti, chat di redazione e letture per giorno usate da `wolfpress-php` |
| `clienti_atlante`, `referenti_clienti_atlante`, `siti_atlante`, `funzionalita_siti_atlante`, `offerte_atlante`, `campi_clienti_atlante` | **Atlante Civico**: clienti, mandati dei referenti, siti, funzioni facoltative, offerte, campi |
| `modelli_documentali_master`, `versioni_modelli_master`, `fascicoli_atlante`, `documenti_atlante`, `firme_documenti_atlante`, `verifiche_atlante`, `audit_atlante` | **Atlante Civico**: modelli MASTER, fascicoli, documenti, prove di firma, verifiche, registro delle operazioni |
| `registro_privacy` | registro di esportazioni, cancellazioni, pulizie automatiche, backup e ripristini |
| `identita_social` | account esterni (Google, Microsoft, Apple, Facebook, GitHub, X, LinkedIn, WordPress.com, Disqus) collegati a un lettore |
| `commenti_articoli` | commenti dei lettori agli articoli |
| `token_email`, `tentativi` | token monouso delle email e limite ai tentativi |

## Sicurezza

- **Email**: cifrata con libsodium (`email_cifrata`) più indice cieco HMAC (`email_hash`) per ricerca e unicità. Nel database non c'è nessun indirizzo in chiaro.
- **Password**: non è cifrata ma sottoposta ad hash **Argon2id** con «pepe» segreto, quindi non è recuperabile da nessuno. Minimo 10 caratteri.
- **Registrazione**: email automatica con link di verifica (valido 24 ore, monouso, salvato solo come hash). Gli `user` sono attivi subito dopo la verifica; editori, politici e giornalisti devono essere approvati da un tecnico. I tecnici si creano solo da terminale.
- **Accesso**: blocco dell'account per 15 minuti dopo 5 errori, limite di tentativi per IP, risposte identiche per email esistenti o no, sessione rigenerata al login, cookie `HttpOnly`/`SameSite`/`Secure`, scadenza dopo 2 ore di inattività, tutte le sessioni chiuse al cambio password.
- **Richieste**: token CSRF obbligatorio su ogni POST, CORS limitato a `CORS_ORIGINI`, solo prepared statement, validazione di ogni campo, errori interni mai mostrati al client.
- **Stripe**: si usa Stripe Checkout, quindi i dati della carta non toccano mai questo server. L'importo è validato dal server e un pagamento diventa «pagato» solo con il webhook firmato di Stripe (firma, importo e sessione verificati; eventi ripetuti ignorati).

## Accesso con un account esterno (Google, Microsoft, Apple, Facebook, GitHub, X, LinkedIn, WordPress.com, Disqus)

Riguarda solo i **lettori** del sito (classe `Social`, pagina `sito/social.php`). Editori, giornalisti,
politici e tecnici continuano a entrare con email e password.

**Come si attiva un fornitore**: si crea un'«app» nella sua console, si registra come indirizzo di ritorno
esattamente `SITO_URL/social.php` (in https) e si copiano le chiavi nel `.env`. Senza chiavi il pulsante non compare.

| Fornitore | Dove si crea | Voci del `.env` |
|---|---|---|
| Google | console.cloud.google.com → API e servizi → Credenziali → ID client OAuth (applicazione web) | `SOCIAL_GOOGLE_ID`, `SOCIAL_GOOGLE_SEGRETO` |
| Microsoft | entra.microsoft.com → Registrazioni app (account personali e di qualsiasi organizzazione) | `SOCIAL_MICROSOFT_ID`, `SOCIAL_MICROSOFT_SEGRETO` |
| Facebook | developers.facebook.com → app → Facebook Login | `SOCIAL_FACEBOOK_ID`, `SOCIAL_FACEBOOK_SEGRETO` |
| GitHub | github.com/settings/developers → OAuth Apps | `SOCIAL_GITHUB_ID`, `SOCIAL_GITHUB_SEGRETO` |
| X | developer.x.com → app → User authentication settings (OAuth 2.0, «Web App») | `SOCIAL_X_ID`, `SOCIAL_X_SEGRETO` |
| LinkedIn | linkedin.com/developers → app → prodotto «Sign In with LinkedIn using OpenID Connect» | `SOCIAL_LINKEDIN_ID`, `SOCIAL_LINKEDIN_SEGRETO` |
| WordPress.com | developer.wordpress.com/apps | `SOCIAL_WORDPRESS_ID`, `SOCIAL_WORDPRESS_SEGRETO` |
| Disqus | disqus.com/api/applications («API Key» e «API Secret») | `SOCIAL_DISQUS_ID`, `SOCIAL_DISQUS_SEGRETO` |
| Apple | developer.apple.com → Services ID + chiave «Sign in with Apple» (serve l'iscrizione a pagamento) | `SOCIAL_APPLE_ID`, `SOCIAL_APPLE_TEAM`, `SOCIAL_APPLE_CHIAVE_ID`, `SOCIAL_APPLE_CHIAVE_FILE` (percorso del file `.p8`, fuori dal web) |

**Regole applicate**

- Dal fornitore si ricevono solo identificativo, nome ed email. Nel database resta l'identificativo (tabella `identita_social`), mai un token.
- La richiesta parte con un codice `state` monouso legato alla sessione, più `nonce` e PKCE dove previsti; del token si controllano emittente, destinatario, scadenza e nonce.
- Un account già esistente viene aperto **solo se il fornitore garantisce che l'email è verificata** (Google, Apple, account Microsoft personali, GitHub, LinkedIn, WordPress.com). Facebook, Disqus e gli account Microsoft di lavoro o scuola non lo garantiscono: se l'email è già registrata l'accesso viene rifiutato, se è nuova l'account nasce «da verificare» e parte la solita email di conferma.
- **X non comunica l'email**: dopo l'accesso il lettore la scrive in `sito/social-email.php` e la conferma dal link ricevuto.
- Se l'email era stata registrata ma mai confermata, al primo accesso verificato la vecchia password viene azzerata.
- Chi non ha una password può sceglierla da «Password dimenticata»; per cancellare l'account conferma scrivendo `ELIMINA`.
- L'unico metodo di accesso non si può scollegare.

**Che cosa è stato collaudato**: tutto il percorso con un finto fornitore (`tests/finto-social.php`, attivato da
`SOCIAL_BASE_PROVA`, ignorato in produzione). **Non** è stato collaudato con i fornitori veri, perché servono le
chiavi: al primo avvio va provato ogni pulsante. Apple in particolare risponde in modo diverso dagli altri (POST
verso il sito e segreto firmato con la chiave `.p8`) ed è il punto più probabile di aggiustamenti. Gli indirizzi di GitHub, X, LinkedIn, WordPress.com e Disqus vengono dalla loro documentazione pubblica; se un fornitore li cambia si correggono nell'elenco `FORNITORI` in cima a `src/Social.php`.

Database già esistente: eseguire una volta `backend/sql/aggiornamento-social-copertine-2026-12.sql`.

## Privacy, backup ed email

Quattro comandi da terminale, dentro `wolfpress-php/backend/php`. I primi due vanno **programmati** (cron su Linux, Utilità di pianificazione su Windows): senza programmazione non succede nulla da solo.

| Comando | Quando | Cosa fa |
|---|---|---|
| `php bin/manutenzione.php` | ogni giorno | applica le scadenze di conservazione (sotto). Con `--prova` mostra che cosa farebbe senza modificare nulla |
| `php bin/backup.php` | ogni notte | copia cifrata di database e file caricati, riletta per controllo; elimina i backup più vecchi di `BACKUP_GIORNI`. `--elenco` li mostra |
| `php bin/ripristina.php FILE.wpbak` | quando serve | ripristina database e file (chiede conferma). Con `--verifica` controlla soltanto il backup |
| `php bin/prova-email.php tuo@indirizzo.it` | dopo aver configurato la posta | mostra la configurazione, controlla SPF e DMARC del dominio e spedisce un'email di prova con il dialogo SMTP |

Esempio di programmazione con cron:

```
30 2 * * * php /percorso/wolfpress-php/backend/php/bin/backup.php >> /var/log/wolfpress-backup.log 2>&1
15 3 * * * php /percorso/wolfpress-php/backend/php/bin/manutenzione.php >> /var/log/wolfpress-manutenzione.log 2>&1
```

**Scadenze applicate da `manutenzione.php`** (tempi nelle voci `PRIVACY_...` del `.env`; i valori predefiniti sono una proposta, li decide il titolare del trattamento e vanno scritti nell'informativa):

- registrazioni mai confermate: cancellate dopo 7 giorni;
- lettori e politici che non accedono da 24 mesi: email di avviso, e dopo altri 30 giorni senza accessi l'account viene cancellato. Un accesso annulla l'avviso. Chi ha un abbonamento attivo non è considerato inattivo;
- ticket risolti o chiusi: cancellati dopo 24 mesi, con i loro messaggi;
- consenso alla newsletter: scade dopo 24 mesi (la newsletter si spegne, l'iscrizione resta);
- token scaduti, tentativi di accesso, eventi Stripe vecchi e pagamenti mai completati.

**Cancellazione di un account** (`src/Privacy.php`): elimina profilo, contenuti, iscrizioni, inviti, partecipazioni e ticket; disdice su Stripe gli abbonamenti attivi. Donazioni e abbonamenti pagati restano per gli obblighi di legge ma senza legame con la persona: se esistono, dell'account resta una riga anonima (senza nome, email, password, profilo). Editori, giornalisti e tecnici non si cancellano da soli perché gestiscono dati di una redazione o del servizio.

**Registro**: esportazioni, cancellazioni, avvisi, pulizie, backup e ripristini finiscono in `registro_privacy`, con soli metadati.

**Backup**: il file `.wpbak` è cifrato con `CHIAVE_BACKUP` e contiene database, archivio di Atlante Civico e loghi. **Non contiene il file `.env`**: senza le chiavi il backup non si apre e le email nel database restano illeggibili, quindi `.env` va conservato a parte in un posto sicuro. I backup vanno copiati anche fuori dal server (`BACKUP_CARTELLA` può puntare a un disco esterno o montato). Per il ripristino serve un utente MySQL che possa ricreare le tabelle (`DB_ADMIN_UTENTE`). Provare un ripristino su un server di prova almeno ogni tre mesi.

**Posta**: in produzione usare `MAIL_DRIVER=smtp` con le credenziali del proprio fornitore e un mittente del proprio dominio; nel DNS del dominio servono i record SPF, DKIM e DMARC indicati dal fornitore, altrimenti le email finiscono nello spam. Se l'avviso di inattività non parte, l'account non viene cancellato: si riprova il giorno dopo.

Su un database già esistente le novità si aggiungono con `wolfpress-php/backend/sql/aggiornamento-gdpr-2026-11.sql`.

## Atlante Civico

La logica è in `src/Atlante.php` (permessi per cliente, cifratura, registro) e `src/Archivio.php` (file).

- **Permessi**: lo staff (account tecnico) gestisce tutto. Un referente accede solo ai clienti per cui ha un mandato verificato e non revocato; chi non ha titolo riceve «non trovato» e il tentativo viene registrato.
- **Dati riservati**: codice fiscale, partita IVA, PEC, sede e campi riservati sono cifrati con `CHIAVE_CIFRATURA`.
- **File**: modelli, documenti e prove di firma stanno in `storage/atlante/`, cifrati; nel database ci sono solo un riferimento casuale e l'impronta SHA-256. Si scaricano solo dopo i controlli.
- **Registro**: `audit_atlante` contiene solo metadati. Per renderlo non modificabile dal sito, togliere all'utente MySQL del sito i permessi di modifica su quella tabella:

```sql
REVOKE UPDATE, DELETE ON wolfpress.audit_atlante FROM 'wolfpress'@'localhost';
```

  (funziona se i permessi sono stati dati tabella per tabella; se sono stati dati su `wolfpress.*`, vanno prima ridati tabella per tabella).
- Su un database già esistente le tabelle si aggiungono con `wolfpress-php/backend/sql/aggiornamento-atlante-civico-2026-11.sql`.

## Stripe

Nella dashboard Stripe creare un webhook verso `https://TUO-DOMINIO/sito/stripe-webhook.php` (oppure `https://TUO-DOMINIO/api/stripe/webhook` se si pubblicano le API) con gli eventi `checkout.session.completed`, `checkout.session.expired`, `checkout.session.async_payment_succeeded`, `checkout.session.async_payment_failed`, `customer.subscription.updated`, `customer.subscription.deleted`, `charge.refunded`, e copiare il segreto `whsec_...` nel `.env`.

Tutti gli incassi arrivano sull'unico conto Stripe della piattaforma: per versare automaticamente a ogni giornale o politico serve Stripe Connect (non incluso). Le donazioni ai politici sono soggette alle norme sul finanziamento della politica: verificarle con un consulente prima di attivarle.

## API

Il browser chiama prima `GET /api/csrf` e manda il valore ricevuto nell'intestazione `X-CSRF-Token` di ogni POST (corpo JSON, `credentials: 'include'`). Dopo l'accesso il token cambia: usare quello restituito da `/api/accesso`.

| Metodo e percorso | Chi | Cosa fa |
|---|---|---|
| `POST /api/registrazione` | tutti | `tipo` (user, editore, politico, giornalista), `nome`, `cognome`, `email`, `password`, `privacy: true` |
| `GET /api/verifica-email?token=` | link dell'email | conferma l'indirizzo |
| `POST /api/accesso` · `POST /api/uscita` · `GET /api/me` | | sessione |
| `POST /api/password/richiesta` · `POST /api/password/nuova` | tutti | password dimenticata |
| `GET /api/giornali` · `GET /api/giornali/{id}/articoli` | tutti | lettura pubblica |
| `POST /api/giornali` | editore | nuova testata |
| `POST /api/giornali/{id}/articoli` | editore, giornalista | nuovo articolo (il giornalista manda in revisione) |
| `POST /api/articoli-giornali/{id}/pubblica` | editore | pubblica |
| `GET /api/politici` · `GET /api/politici/{id}/articoli` | tutti | lettura pubblica |
| `POST /api/politici/articoli` | politico | nuovo articolo |
| `GET /api/eventi` · `GET /api/eventi/miei` | tutti · account | eventi pubblici · miei inviti e presenze |
| `POST /api/eventi` | politico, editore | crea (`politici_organizzatori`, `giornali_organizzatori`) |
| `POST /api/eventi/{id}/conferma` | politico, editore | accetta di co-organizzare |
| `POST /api/eventi/{id}/inviti` | organizzatore | invita `politici` e `giornalisti` (email automatica) |
| `POST /api/eventi/{id}/risposta` | politico, giornalista | `accetta: true/false` |
| `POST /api/eventi/{id}/partecipa` | politico, giornalista, user | partecipa |
| `POST /api/eventi/{id}/annulla` | organizzatore | annulla l'evento |
| `GET/POST /api/iscrizioni` · `POST /api/iscrizioni/annulla` | user | `giornale_id` oppure `politico_id` |
| `POST /api/donazioni` | tutti | `giornale_id` o `politico_id`, `importo_centesimi` → `url_pagamento` |
| `GET/POST /api/abbonamenti` | user | `giornale_id`, `piano` → `url_pagamento` |
| `POST /api/stripe/webhook` | Stripe | conferma dei pagamenti |
| `GET/POST /api/ticket` · `GET /api/ticket/{id}` · `POST /api/ticket/{id}/messaggi` | account | assistenza |
| `POST /api/ticket/{id}/gestione` | tecnico | presa in carico e stato |
| `GET /api/tecnico/account-in-attesa` · `POST /api/tecnico/account/{id}` | tecnico | `azione`: approva / sospendi |

## Prova automatica

Con lo schema caricato in un database **vuoto di prova** (non quello usato da `wolfpress-php`: la prova usa chiavi di cifratura proprie):

```bash
DB_UTENTE=wolfpress DB_PASSWORD=... php tests/prova.php
```

Avvia il server e una finta API Stripe ed esegue 77 controlli. Non contatta la vera Stripe né un vero server SMTP: quei due collegamenti vanno provati con le proprie chiavi di test.
