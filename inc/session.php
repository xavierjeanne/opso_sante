<?php
/** Pages réservées aux utilisateurs connectés. */
require_once __DIR__ . '/session_init.php';
if (!isset($_SESSION['user'])) {
    Security::rediriger('index.php');
}
header('Cache-Control: no-store');
