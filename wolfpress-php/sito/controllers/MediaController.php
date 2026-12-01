<?php
/**
 * Serve le immagini di copertina degli articoli (salvate fuori dalla cartella pubblica).
 */
declare(strict_types=1);

final class MediaController extends SitoController
{
    public function copertina(): void
    {
        $file = Articolo::fileCopertina($this->parametro('f', 80));
        if ($file === '') {
            http_response_code(404);
            return;
        }
        $tipi = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        header('Content-Type: ' . $tipi[pathinfo($file, PATHINFO_EXTENSION)]);
        header('Content-Length: ' . filesize($file));
        // Il nome cambia a ogni caricamento: il browser può tenere l'immagine a lungo.
        header('Cache-Control: public, max-age=2592000, immutable');
        readfile($file);
    }
}
