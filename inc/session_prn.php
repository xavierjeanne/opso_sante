<?php
/** Back-office : pages réservées aux administrateurs PRN. */
require_once __DIR__ . '/session_admin.php';
if (Security::role() !== User::PRN) {
    http_response_code(403);
    exit('Accès refusé.');
}
