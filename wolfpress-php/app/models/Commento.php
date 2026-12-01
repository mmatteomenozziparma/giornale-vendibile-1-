<?php
/**
 * Commenti dei lettori agli articoli (tabella "commenti_articoli").
 * Si commenta solo dopo l'accesso; il testo è semplice testo, mai HTML.
 */
declare(strict_types=1);

final class Commento
{
    public const MINIMO = 2;
    public const MASSIMO = 2000;

    /** Commenti visibili di un articolo, dal più vecchio, con il nome da mostrare. */
    public static function perArticolo(string $articolo): array
    {
        return array_map(static function (array $r): array {
            // Si mostra il soprannome scelto dal lettore, altrimenti nome e iniziale del cognome.
            $cognome = trim((string) $r['cognome']);
            $nome = trim((string) $r['nickname']) !== '' ? trim((string) $r['nickname']) : trim($r['nome'] . ($cognome !== '' ? ' ' . mb_strtoupper(mb_substr($cognome, 0, 1)) . '.' : ''));
            return [
                'id' => (string) $r['id'],
                'autore_id' => (int) $r['generalita_id'],
                'autore' => $nome,
                'redazione' => in_array($r['tipo'], ['editore', 'giornalista'], true),
                'testo' => $r['testo'],
                'data' => ora_locale($r['creato_il'], 'Y-m-d'),
                'ora' => ora_locale($r['creato_il'], 'H:i'),
            ];
        }, Database::righe(
            "SELECT c.id, c.generalita_id, c.testo, c.creato_il, g.nome, g.cognome, g.tipo, u.nickname
             FROM commenti_articoli c JOIN generalita g ON g.id = c.generalita_id LEFT JOIN `user` u ON u.generalita_id = g.id
             WHERE c.articolo_id = ? AND c.stato = 'visibile' ORDER BY c.id",
            [(int) $articolo]
        ));
    }

    /** Aggiunge un commento. Restituisce '' se è andato bene, altrimenti l'errore da mostrare. */
    public static function crea(string $articolo, int $autore, string $testo): string
    {
        $testo = trim((string) preg_replace('/\R{3,}/u', "\n\n", str_replace("\0", '', $testo)));
        $lunghezza = mb_strlen($testo);
        if ($lunghezza < self::MINIMO || $lunghezza > self::MASSIMO) {
            return 'Il commento deve avere da ' . self::MINIMO . ' a ' . numero(self::MASSIMO) . ' caratteri.';
        }
        try {
            // Al massimo 8 commenti in 10 minuti dallo stesso indirizzo.
            Account::limita('commento', 8, 10);
            Account::segna('commento');
        } catch (ErroreApi) {
            return 'Stai commentando troppo in fretta: riprova tra qualche minuto.';
        }
        Database::inserisci('commenti_articoli', ['articolo_id' => (int) $articolo, 'generalita_id' => $autore, 'testo' => $testo]);
        return '';
    }

    public static function trova(string $id): ?array
    {
        return ctype_digit($id) ? Database::riga(
            'SELECT c.id, c.generalita_id, a.slug, j.slug AS testata FROM commenti_articoli c
             JOIN articoli_giornali a ON a.id = c.articolo_id JOIN giornali j ON j.id = a.giornale_id WHERE c.id = ?',
            [(int) $id]
        ) : null;
    }

    /** L'autore cancella il proprio commento. */
    public static function elimina(string $id): void
    {
        Database::esegui('DELETE FROM commenti_articoli WHERE id = ?', [(int) $id]);
    }

    /** Chi modera toglie il commento dalla pagina (resta nel database). */
    public static function nascondi(string $id): void
    {
        Database::esegui("UPDATE commenti_articoli SET stato = 'nascosto' WHERE id = ?", [(int) $id]);
    }
}
