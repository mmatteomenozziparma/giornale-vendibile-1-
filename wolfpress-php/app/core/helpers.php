<?php
/**
 * Funzioni di aiuto usate nelle viste e nei controller.
 */
declare(strict_types=1);

/**
 * Da usare in cima a ogni file di pagina: extract(pagina(__FILE__));
 * Esegue il controller della pagina e restituisce i dati per il suo HTML (vedi app/core/Pagina.php).
 */
function pagina(string $file): array
{
    return Pagina::avvia($file);
}

/** Protegge un testo prima di stamparlo in HTML (anti XSS). */
function e($valore): string
{
    return htmlspecialchars((string) $valore, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Legge una voce di app/config.php. */
function config(string $chiave, $predefinito = null)
{
    return $GLOBALS['wp_config'][$chiave] ?? $predefinito;
}

/** Indirizzo di una pagina o azione del front end corrente: url('notizie/articolo', ['slug' => 'x']) → articolo.php?slug=x */
function url(string $rotta = '', array $parametri = [], string $ancora = ''): string
{
    return costruisci_url(APP_BASE, Pagina::fronte(), $rotta, $parametri, $ancora);
}

/** Indirizzo di una rotta del sito pubblico (usabile anche dal portale). */
function url_sito(string $rotta = '', array $parametri = [], string $ancora = ''): string
{
    return costruisci_url(ROOT_BASE . '/sito', 'sito', $rotta, $parametri, $ancora);
}

/** Indirizzo di una rotta del portale (usabile anche dal sito). */
function url_portale(string $rotta = '', array $parametri = [], string $ancora = ''): string
{
    return costruisci_url(ROOT_BASE . '/portale', 'portale', $rotta, $parametri, $ancora);
}

/**
 * Ogni rotta "controller/azione" porta a un file .php: quello della pagina
 * (es. 'notizie/articolo' → articolo.php) oppure, per le azioni dei form,
 * la pagina del controller con ?azione= (es. 'accesso/entra' → login.php?azione=entra).
 */
function costruisci_url(string $base, string $fronte, string $rotta, array $parametri, string $ancora): string
{
    [$file, $azione] = Pagina::indirizzo($fronte, $rotta);
    $query = ($azione !== null ? ['azione' => $azione] : []) + $parametri;
    $indirizzo = $base . '/' . $file;
    if ($query) {
        $indirizzo .= '?' . http_build_query($query);
    }
    return $indirizzo . ($ancora !== '' ? '#' . $ancora : '');
}

/** File statico del front end corrente (css, js). */
function asset(string $percorso): string
{
    return APP_BASE . '/assets/' . ltrim($percorso, '/') . versione_file(dirname($_SERVER['SCRIPT_FILENAME']) . '/assets/' . $percorso);
}

/** File statico condiviso (Bootstrap, base.css). */
function asset_comune(string $percorso): string
{
    return ROOT_BASE . '/assets/' . ltrim($percorso, '/') . versione_file(WP_ROOT . '/assets/' . $percorso);
}

function versione_file(string $file): string
{
    return is_file($file) ? '?v=' . filemtime($file) : '';
}

/** Iniziali di un nome: "Giulia Serra" diventa "GS". */
function iniziali(string $nome): string
{
    $lettere = '';
    foreach (preg_split('/\s+/', trim($nome)) ?: [] as $parola) {
        if ($parola !== '') {
            $lettere .= mb_strtoupper(mb_substr($parola, 0, 1));
        }
    }
    return mb_substr($lettere, 0, 2);
}

/** Sigla della testata per il riquadro del marchio: "Il Torrente" diventa "IT", "Cronache di Città" diventa "CC". */
function sigla(string $nome): string
{
    if (preg_match_all('/\p{Lu}/u', $nome, $maiuscole) && count($maiuscole[0]) >= 2) {
        return $maiuscole[0][0] . $maiuscole[0][1];
    }
    $iniziali = iniziali($nome);
    return mb_strlen($iniziali) >= 2 ? $iniziali : mb_strtoupper(mb_substr(trim($nome), 0, 2));
}

/** Classe CSS del bollino in base allo stato. */
function classe_stato(string $stato): string
{
    $mappa = [
        'Pubblicato' => 'ok', 'Attivo' => 'ok', 'Operativo' => 'ok', 'Aperto' => 'ok', 'Risolto' => 'neutro',
        'Normale' => 'ok', 'Bassa' => 'neutro', 'Alta' => 'attenzione', 'Urgente' => 'errore',
        'In revisione' => 'attenzione', 'In lavorazione' => 'attenzione', 'Manutenzione' => 'attenzione',
        'Bozza' => 'neutro', 'Sospeso' => 'neutro', 'Degradato' => 'errore',
        // Atlante Civico
        'Verificato' => 'ok', 'Verificata' => 'ok', 'Attiva' => 'ok', 'Autorizzata' => 'ok', 'Approvata' => 'ok', 'Accettata' => 'ok',
        'Accettato' => 'ok', 'Firmato' => 'ok', 'Conclusa' => 'ok', 'Completo' => 'ok', 'Riuscita' => 'ok',
        'Da verificare' => 'attenzione', 'In verifica' => 'attenzione', 'Richiesta' => 'attenzione', 'Inviata' => 'attenzione',
        'Pronto per la firma' => 'attenzione', 'Integrazioni richieste' => 'attenzione', 'Collaudo' => 'attenzione', 'Da fare' => 'attenzione',
        'Negata' => 'errore', 'Errore' => 'errore', 'Rifiutata' => 'errore', 'Rifiutato' => 'errore', 'Revocato' => 'errore',
    ];
    return 'wp-stato wp-stato-' . ($mappa[$stato] ?? 'neutro');
}

function bollino(string $stato): string
{
    return '<span class="' . classe_stato($stato) . '">' . e($stato) . '</span>';
}

/** Data in italiano: "2026-11-05" diventa "5 novembre 2026". */
function data_it(string $data, bool $conAnno = true): string
{
    $mesi = ['', 'gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];
    $t = strtotime($data);
    if ($t === false) {
        return $data;
    }
    return (int) date('j', $t) . ' ' . $mesi[(int) date('n', $t)] . ($conAnno ? ' ' . date('Y', $t) : '');
}

/** Giorno e mese breve per i riquadri dell'agenda: ['18', 'nov']. */
function giorno_mese(string $data): array
{
    $mesi = ['', 'gen', 'feb', 'mar', 'apr', 'mag', 'giu', 'lug', 'ago', 'set', 'ott', 'nov', 'dic'];
    $t = strtotime($data);
    if ($t === false) {
        return ['--', ''];
    }
    return [date('d', $t), $mesi[(int) date('n', $t)]];
}

/** Numero con il punto delle migliaia: 14840 diventa "14.840". */
function numero(int $n): string
{
    return number_format($n, 0, ',', '.');
}

/** Trasforma il testo semplice di un articolo in paragrafi HTML sicuri. */
function paragrafi(string $testo): string
{
    $html = '';
    foreach (preg_split('/\R{2,}/', trim($testo)) ?: [] as $blocco) {
        if (trim($blocco) !== '') {
            $html .= '<p>' . nl2br(e(trim($blocco))) . '</p>';
        }
    }
    return $html;
}

/** Confronto di testo senza distinzione tra maiuscole e minuscole. */
function contiene(string $testo, string $ricerca): bool
{
    return $ricerca === '' || mb_stripos($testo, $ricerca) !== false;
}

/** Accetta solo indirizzi https validi (link delle videochiamate e dei social). */
function url_https_valido(string $indirizzo): bool
{
    return $indirizzo !== ''
        && mb_strlen($indirizzo) <= 300
        && filter_var($indirizzo, FILTER_VALIDATE_URL) !== false
        && stripos($indirizzo, 'https://') === 0;
}

/** Rende selezionata un'opzione di una select. */
function selezionato($a, $b): string
{
    return (string) $a === (string) $b ? ' selected' : '';
}

/** Decodifica una colonna JSON del database (array vuoto se manca o non è valida). */
function da_json(?string $testo): array
{
    $dati = $testo === null || $testo === '' ? [] : json_decode($testo, true);
    return is_array($dati) ? $dati : [];
}

function in_json(array $dati): string
{
    return (string) json_encode($dati, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/** Data e ora del database (UTC) nel fuso italiano: ora_locale('2026-11-05 08:00:00') → '2026-11-05 09:00'. */
function ora_locale(?string $utc, string $formato = 'Y-m-d H:i'): string
{
    if ($utc === null || $utc === '') {
        return '';
    }
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Europe/Rome'))->format($formato);
}

/** Data e ora italiane nel formato UTC del database. */
function ora_utc(string $locale): string
{
    return (new DateTimeImmutable($locale, new DateTimeZone('Europe/Rome')))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

/** "Giulia Maria Serra" → ['Giulia Maria', 'Serra']. */
function nome_cognome(string $completo): array
{
    $parti = preg_split('/\s+/', trim($completo)) ?: [];
    $cognome = count($parti) > 1 ? (string) array_pop($parti) : '';
    return [implode(' ', $parti), $cognome];
}

/** Dicitura mostrata solo quando il sito contiene dati di prova (voce "demo" di app/config.php). */
function demo(string $testo, string $altrimenti = ''): string
{
    return config('demo') ? $testo : $altrimenti;
}
