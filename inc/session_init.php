<?php
/** Démarrage sécurisé de la session et en-têtes. À inclure en tête des pages publiques. */
require_once __DIR__ . '/conf.php';

const SESSION_IDLE_TIMEOUT = 1800; // 30 minutes

$__https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
if (ENVIR !== 'dev' && !$__https) {
    header('Location: ' . URLSITE, true, 301); // URLSITE est en https en production
    exit;
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin'); // les jetons des liens ne sortent pas du site
header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
if ($__https) {
    header('Strict-Transport-Security: max-age=31536000');
}

ini_set('session.use_strict_mode', '1');
ini_set('session.gc_maxlifetime', (string)SESSION_IDLE_TIMEOUT);
session_name('opsosante'); // propre à la plateforme : plusieurs sites partagent le serveur de dev
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => parse_url(URLSITE, PHP_URL_PATH) ?: '/',
    'secure'   => $__https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
unset($__https);

if (isset($_SESSION['user'])) {
    if (time() - ($_SESSION['last_activity'] ?? 0) > SESSION_IDLE_TIMEOUT) {
        $_SESSION = [];
        session_regenerate_id(true);
        Security::message('Vous avez été déconnecté après 30 minutes d\'inactivité.', 'warning');
    } else {
        // Compte relu à chaque page : désactivation, changement de rôle ou de mot de passe immédiats
        $__u = User::open((int)$_SESSION['user']['id']);
        if (!$__u || !$__u['active'] || !hash_equals(User::empreinte($__u), (string)($_SESSION['user']['empreinte'] ?? ''))) {
            $_SESSION = [];
            session_regenerate_id(true);
            Security::message('Votre session a été fermée. Reconnectez-vous.', 'warning');
        } else {
            $_SESSION['user']['role'] = (int)$__u['idRole'];
            $_SESSION['last_activity'] = time();
        }
        unset($__u);
    }
}
