<?php
require_once __DIR__ . '/session_init.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user'])) {
    Security::checkCsrf();
    Security::log('logout');
    $_SESSION = [];
    session_regenerate_id(true);
    Security::message('Vous êtes déconnecté.');
}
Security::rediriger('index.php');
