<?php
/* Menu du back-office : ajouter ici les futures fonctionnalités. */
$menu = [
    ['back/index.php', 'fa-gauge', 'Tableau de bord'],
    ['back/users.php', 'fa-users', 'Utilisateurs'],
];
if (Security::role() === User::PRN) {
    $menu[] = ['back/journal.php', 'fa-clipboard-list', 'Journal'];
}
$menu[] = ['home.php', 'fa-arrow-up-right-from-square', 'Voir le site'];
include __DIR__ . '/menu.php';
