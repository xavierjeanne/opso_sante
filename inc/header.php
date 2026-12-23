<?php
/* Menu du front client : ajouter ici les futures fonctionnalités. */
$menu = [['home.php', 'fa-house', 'Accueil']];
if (User::rolesGerables()) {
    $menu[] = ['back/index.php', 'fa-gear', 'Administration'];
}
include __DIR__ . '/menu.php';
