<?php
require_once __DIR__ . '/../inc/session_admin.php';
$parPage = 50;
$page    = max(1, min(100000, (int)($_GET['page'] ?? 1)));
$search  = is_string($_GET['search'] ?? null) ? mb_substr(trim($_GET['search']), 0, 100) : '';
[$users, $total] = User::rechercher($search, $page, $parPage);
$filtres = $search !== '' ? ['search' => $search] : [];
$titre = 'Utilisateurs';
include __DIR__ . '/../inc/head.php';
include __DIR__ . '/../inc/header_back.php';
?>
<h1>Utilisateurs</h1>
<div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
    <form method="get" class="d-flex gap-2" role="search">
        <input type="search" name="search" class="form-control" maxlength="100" placeholder="Nom, e-mail, fonction" aria-label="Rechercher un utilisateur" value="<?= Security::e($search) ?>">
        <button class="btn btn-outline-dark" type="submit">Rechercher</button>
    </form>
    <a href="users_edit.php" class="btn btn-primary"><i class="fa-solid fa-plus" aria-hidden="true"></i> Ajouter</a>
</div>
<?php if (!$users) { ?>
<p>Aucun utilisateur<?= $search !== '' ? ' ne correspond à cette recherche' : '' ?>.</p>
<?php } else { ?>
<div class="table-responsive">
<table class="table table-striped align-middle">
    <thead><tr><th>Nom</th><th>E-mail</th><th>Fonction</th><th>Rôle</th><th>État</th><th>Dernière connexion</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($users as $u) { ?>
    <tr>
        <td><?= Security::e(trim($u['prenom'] . ' ' . $u['nom'])) ?></td>
        <td><?= Security::e($u['email']) ?></td>
        <td><?= Security::e($u['fonction']) ?></td>
        <td><?= Security::e(User::ROLES[(int)$u['idRole']] ?? '') ?></td>
        <td><?= !$u['active'] ? 'Désactivé' : ($u['pswd'] === null ? 'Invité' : 'Actif') ?></td>
        <td><?= $u['derniereConnexion'] ? date('d/m/Y H:i', strtotime($u['derniereConnexion'])) : 'Jamais' ?></td>
        <td class="text-nowrap"><a href="users_edit.php?id=<?= (int)$u['id'] ?>">Modifier</a><?php if (Security::role() === User::PRN) { ?>
            &nbsp; <a href="users_rgpd.php?id=<?= (int)$u['id'] ?>">RGPD</a><?php } ?></td>
    </tr>
    <?php } ?>
    </tbody>
</table>
</div>
<?php }
include __DIR__ . '/../inc/pagination.php';
include __DIR__ . '/../inc/footer.php'; ?>
