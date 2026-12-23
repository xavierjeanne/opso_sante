<?php
require_once __DIR__ . '/../inc/session_admin.php';
$roles = implode(',', User::rolesGerables());
$nb = Connexion::run("SELECT COALESCE(SUM(active = 1), 0) AS actifs, COALESCE(SUM(active = 0), 0) AS inactifs,
                      COALESCE(SUM(active = 1 AND pswd IS NULL), 0) AS attente
                      FROM user WHERE dateEffacement IS NULL AND idRole IN ($roles)")->fetch();
$titre = 'Tableau de bord';
include __DIR__ . '/../inc/head.php';
include __DIR__ . '/../inc/header_back.php';
?>
<h1>Tableau de bord</h1>
<h2>Comptes</h2>
<dl class="fiche">
    <dt>Actifs</dt><dd><?= (int)$nb['actifs'] ?></dd>
    <dt>Dont mot de passe pas encore choisi</dt><dd><?= (int)$nb['attente'] ?></dd>
    <dt>Désactivés</dt><dd><?= (int)$nb['inactifs'] ?></dd>
</dl>
<p><a href="users.php" class="btn btn-primary">Gérer les utilisateurs</a></p>
<?php include __DIR__ . '/../inc/footer.php'; ?>
