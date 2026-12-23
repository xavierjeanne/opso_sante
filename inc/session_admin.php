<?php
/** Back-office : administrateurs PRN et Opso Santé. */
require_once __DIR__ . '/session.php';
if (!User::rolesGerables()) {
    http_response_code(403);
    exit('Accès refusé.');
}
