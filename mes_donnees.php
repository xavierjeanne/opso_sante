<?php
/* Droit d'accès et portabilité : l'utilisateur télécharge ses propres données. */
require_once __DIR__ . '/inc/session.php';
Security::log('donnees_exportees', 'par la personne');
DonneesPersonnelles::telecharger(User::open($_SESSION['user']['id']));
