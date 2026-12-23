<?php
require_once __DIR__ . '/inc/session.php';
$titre = 'Accueil';
include __DIR__ . '/inc/head.php';
include __DIR__ . '/inc/header.php';
?>
<h1>Bienvenue<?= $_SESSION['user']['nom'] !== '' ? ', ' . Security::e($_SESSION['user']['nom']) : '' ?></h1>
<p>Aucun service n'est encore ouvert sur la plateforme.</p>
<?php include __DIR__ . '/inc/footer.php'; ?>
