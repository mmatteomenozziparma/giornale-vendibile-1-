<?php
/**
 * Finto fornitore di accesso (Google, Microsoft, Apple, Facebook) per le prove locali.
 * Si usa con SOCIAL_BASE_PROVA=http://127.0.0.1:8093 (ignorato in produzione).
 * La persona restituita si sceglie scrivendo un file JSON in storage/finto-social.json:
 *   {"sub": "123", "email": "a@b.example", "email_verified": true, "given_name": "Ada", "family_name": "Rossi"}
 */
[, $fornitore, $azione] = array_pad(explode('/', (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), 3, '');
$persona = json_decode((string) @file_get_contents(dirname(__DIR__) . '/storage/finto-social.json'), true)
    ?: ['sub' => 'prova-1', 'email' => 'lettore.prova@social.example', 'email_verified' => true, 'given_name' => 'Lettore', 'family_name' => 'Di Prova'];
$b64 = static fn (string $s): string => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');

if ($azione === 'autorizza') {
    // Nessuna pagina di accesso: si torna subito al sito, con il nonce dentro al codice.
    $codice = $b64(json_encode(['nonce' => $_GET['nonce'] ?? '']));
    header('Location: ' . $_GET['redirect_uri'] . '?' . http_build_query(['code' => $codice, 'state' => $_GET['state'] ?? '']), true, 302);
    exit;
}
header('Content-Type: application/json');
if ($azione === 'token') {
    $codice = json_decode((string) base64_decode(strtr($_POST['code'] ?? '', '-_', '+/')), true) ?: [];
    $token = $persona + [
        'iss' => 'http://' . $_SERVER['HTTP_HOST'] . '/' . $fornitore,
        'aud' => $_POST['client_id'] ?? '',
        'exp' => time() + 300,
        'nonce' => $codice['nonce'] ?? '',
    ];
    echo json_encode(['access_token' => 'accesso-di-prova', 'id_token' => $b64('{"alg":"none"}') . '.' . $b64(json_encode($token)) . '.' . $b64('firma')]);
} elseif ($azione === 'profilo') {
    echo json_encode(['id' => $persona['sub'], 'email' => $persona['email'] ?? '', 'first_name' => $persona['given_name'] ?? '', 'last_name' => $persona['family_name'] ?? '']);
} else {
    http_response_code(404);
    echo '{}';
}
