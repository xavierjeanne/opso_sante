<?php
require_once __DIR__ . '/../inc/session_admin.php';
$id = (int)($_GET['id'] ?? 0);
$u  = ['idRole' => User::UTILISATEUR, 'email' => '', 'nom' => '', 'prenom' => '', 'fonction' => '', 'tel' => '', 'active' => 1, 'pswd' => null];
if ($id > 0) {
    $u = User::openGerable($id);
    if (!$u) {
        Security::message('Utilisateur introuvable.', 'danger');
        Security::rediriger('back/users.php');
    }
}
// saisie refusée : on réaffiche ce qui avait été rempli
if (($_SESSION['saisie']['id'] ?? null) === $id) {
    $u = array_merge($u, $_SESSION['saisie']['valeurs']);
}
unset($_SESSION['saisie']);
$moi   = $id === $_SESSION['user']['id'];
$titre = $id ? "Modifier l'utilisateur" : 'Ajouter un utilisateur';
include __DIR__ . '/../inc/head.php';
include __DIR__ . '/../inc/header_back.php';
?>
<p><a href="users.php">Retour aux utilisateurs</a></p>
<h1><?= $titre ?></h1>
<form method="post" action="actions.php" class="row g-3">
    <?= Security::csrfField() ?>
    <input type="hidden" name="action" value="edituser">
    <input type="hidden" name="id" value="<?= $id ?>">
    <?php foreach ([['prenom', 'Prénom', 'text', 100, true], ['nom', 'Nom', 'text', 100, true], ['email', 'Adresse e-mail', 'email', 190, true],
                    ['tel', 'Téléphone', 'tel', 30, false], ['fonction', 'Fonction', 'text', 150, false]] as [$champ, $libelle, $type, $max, $requis]) { ?>
    <div class="col-md-6">
        <label for="<?= $champ ?>" class="form-label"><?= $libelle . ($requis ? '' : ' (facultatif)') ?></label>
        <input type="<?= $type ?>" id="<?= $champ ?>" name="<?= $champ ?>" class="form-control" maxlength="<?= $max ?>" value="<?= Security::e($u[$champ]) ?>"<?= $requis ? ' required' : '' ?>>
    </div>
    <?php } ?>
    <div class="col-md-6">
        <label for="idRole" class="form-label">Rôle</label>
        <select id="idRole" name="idRole" class="form-select"<?= $moi ? ' disabled' : '' ?>>
            <?php foreach (User::rolesGerables() as $r) { ?>
            <option value="<?= $r ?>"<?= $r === (int)$u['idRole'] ? ' selected' : '' ?>><?= Security::e(User::ROLES[$r]) ?></option>
            <?php } ?>
        </select>
    </div>
    <?php if ($id && !$moi) { ?>
    <div class="col-12">
        <div class="form-check">
            <input type="checkbox" id="active" name="active" value="1" class="form-check-input"<?= $u['active'] ? ' checked' : '' ?>>
            <label for="active" class="form-check-label">Compte actif</label>
        </div>
        <p class="form-text">Un compte désactivé ne peut plus se connecter. Ses données sont effacées après <?= DonneesPersonnelles::DELAI_EFFACEMENT_JOURS ?> jours.</p>
    </div>
    <?php } elseif (!$id) { ?>
    <p class="col-12 form-text">La personne recevra un e-mail pour choisir elle-même son mot de passe.</p>
    <?php } ?>
    <div class="col-12"><button type="submit" class="btn btn-primary">Enregistrer</button></div>
</form>
<?php if ($id && !$moi && $u['active']) { ?>
<h2>Accès</h2>
<form method="post" action="actions.php" data-confirm="Envoyer un lien de choix du mot de passe à cette personne ?">
    <?= Security::csrfField() ?>
    <input type="hidden" name="action" value="inviter">
    <input type="hidden" name="id" value="<?= $id ?>">
    <button type="submit" class="btn btn-outline-dark">Envoyer un lien pour choisir le mot de passe</button>
</form>
<?php }
include __DIR__ . '/../inc/footer.php'; ?>
