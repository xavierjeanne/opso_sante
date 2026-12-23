<?php
/* Consultation du journal de sécurité (PRN). */
require_once __DIR__ . '/../inc/session_prn.php';
$parPage = 100;
$page    = max(1, min(100000, (int)($_GET['page'] ?? 1)));
$search  = is_string($_GET['search'] ?? null) ? mb_substr(trim($_GET['search']), 0, 100) : '';
$where   = $search !== '' ? 'WHERE username LIKE ? OR action LIKE ?' : '';
$motif   = '%' . addcslashes($search, '\\%_') . '%';
$params  = $search !== '' ? [$motif, $motif] : [];
$total   = (int)Connexion::run("SELECT COUNT(*) FROM journal $where", $params)->fetchColumn();
$lignes  = Connexion::run("SELECT * FROM journal $where ORDER BY id DESC LIMIT $parPage OFFSET " . ($page - 1) * $parPage, $params)->fetchAll();
$filtres = $search !== '' ? ['search' => $search] : [];
$titre   = 'Journal';
include __DIR__ . '/../inc/head.php';
include __DIR__ . '/../inc/header_back.php';
?>
<h1>Journal</h1>
<form method="get" class="d-flex gap-2 mb-3" role="search">
    <input type="search" name="search" class="form-control w-auto" maxlength="100" placeholder="E-mail ou action" aria-label="Rechercher dans le journal" value="<?= Security::e($search) ?>">
    <button class="btn btn-outline-dark" type="submit">Rechercher</button>
</form>
<div class="table-responsive">
<table class="table table-sm table-striped">
    <thead><tr><th>Date</th><th>Compte</th><th>Adresse IP</th><th>Action</th><th>Détails</th></tr></thead>
    <tbody>
    <?php foreach ($lignes as $l) { ?>
    <tr>
        <td class="text-nowrap"><?= date('d/m/Y H:i:s', strtotime($l['dateAction'])) ?></td>
        <td><?= Security::e($l['username']) ?></td>
        <td><?= Security::e($l['ip']) ?></td>
        <td><?= Security::e($l['action']) ?></td>
        <td><?= Security::e($l['details']) ?></td>
    </tr>
    <?php } ?>
    </tbody>
</table>
</div>
<?php
include __DIR__ . '/../inc/pagination.php';
include __DIR__ . '/../inc/footer.php'; ?>
