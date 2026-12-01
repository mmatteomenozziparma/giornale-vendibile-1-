# Il Torrente — giornale digitale vendibile (prototipo)

**Il Torrente** è il nome del sito: racconta la politica di Parma e della sua provincia (il nome viene dal torrente Parma, che attraversa la città). Sostituisce i nomi precedenti «WolfPress» e «Il Punto»; cartelle, database e cookie conservano il vecchio nome tecnico `wolfpress`. Questo repository contiene una **ricostruzione dimostrativa** dei requisiti delle conversazioni fino al **6 novembre 2026**, non una copia integrale dei sorgenti storici, che non erano recuperabili.

## Cartelle
- `frontend/`: HTML, CSS e JavaScript responsive, homepage, articoli, sezioni, ricerca, politica e anteprima pannelli.
- `backend-node/`: server locale Node.js, API articoli e ticket in memoria, test automatici.
- `wolfpress-php/backend/sql/` e `wolfpress-php/backend/php/`: **backend PHP + SQL** per portale e sito (account con email cifrate e password Argon2id, email automatiche, eventi, ticket, donazioni e abbonamenti Stripe). Istruzioni in `wolfpress-php/backend/php/README.md`. I due front end di `wolfpress-php/` usano questo backend e questo database.
- `docs/INVENTARIO-E-GAP.md`: elenco delle funzioni richieste, stato reale e asset non recuperati.

- `wolfpress-php/`: **versione PHP (MVC) + Bootstrap** costruita sul PDF delle schermate del 6 novembre 2026. Contiene due front end: `portale/` (single page application per editori, giornalisti, politici e tecnici) e `sito/` (sito pubblico per i lettori). Istruzioni in `wolfpress-php/README.md`.

## Avvio della versione PHP
Preparare prima database e backend (`wolfpress-php/backend/php/README.md`), poi con **PHP >= 8.1** aprire un terminale nella cartella `wolfpress-php` ed eseguire `php -S localhost:8080 router.php`. Poi aprire **http://localhost:8080/sito/** e **http://localhost:8080/portale/**.

## Avvio del prototipo Node.js (Windows o Mac)
Installare **Node.js >= 20** e aprire un terminale nella cartella `backend-node`.

```sh
npm test
npm start
```

Poi aprire **http://127.0.0.1:3000**. Non servono pacchetti npm esterni. Il server si collega esclusivamente a localhost e **non va esposto pubblicamente**.

## Cosa è funzionante
Homepage, sei articoli demo, sezioni, ricerca, schede politiche di esempio, struttura responsive, pannelli visuali per editore/giornalista/tecnico/cliente, ticket demo con API in memoria. Non sono implementate autenticazione, ruoli server-side, database permanente, workflow CMS reale, chat, videochat, sistemi multi-tenant e fatturazione.

## Sicurezza e pubblicazione
I pannelli non sono protetti da login: il selettore cambia soltanto la vista. Non inserire dati reali, credenziali o informazioni riservate. Prima della produzione occorrono sicurezza per tenant, autenticazione, database, autorizzazioni, backup, privacy, verifiche accessibilità e integrazione di un CMS.

## Materiale storico mancante
Il codice WordPress di **Prova3055**, la cartella originale `dist/` della demo «Il Punto» e le immagini originali non erano disponibili come file sorgente. Il PDF delle schermate del 6 novembre 2026 è stato fornito il 14 novembre 2026 ed è la base di `wolfpress-php/`: le schermate sono state ricostruite a partire dal PDF, non importate dai sorgenti originali.

Vedere `docs/INVENTARIO-E-GAP.md` per la matrice dettagliata.