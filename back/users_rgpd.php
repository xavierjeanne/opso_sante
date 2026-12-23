<?php
/* Droits des personnes (RGPD) : export et effacement d'un compte. Voir class/DonneesPersonnelles.php */
require_once __DIR__ . '/../inc/session_prn.php';
$u = User::openGerable((int)($_GET['id'] ?? 0));
if (!$u) {
    Security::message('Utilisateur introuvable.', 'danger');
    Security::rediriger('back/users.php');
}
$titre = 'Données personnelles';
include __DIR__ . '/../inc/head.php';
include __DIR__ . '/../inc/header_back.php';
?>
<p><a href="users.php">Retour aux utilisateurs</a></p>
<h1>Données personnelles de <?= Security::e(trim($u['prenom'] . ' ' . $u['nom'])) ?></h1>
<p>PRN est sous-traitant : n'exportez ou n'effacez un compte que sur demande écrite d'Opso Santé.</p>

<h2>Export</h2>
<form method="post" action="actions.php">
    <?= Security::csrfField() ?>
    <input type="hidden" name="action" value="exporter">
    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
    <button type="submit" class="btn btn-outline-dark">Télécharger les données (JSON)</button>
</form>

<h2>Effacement</h2>
<?php if ((int)$u['id'] === $_SESSION['user']['id']) { ?>
<p>Vous ne pouvez pas effacer votre propre compte.</p>
<?php } else { ?>
<p>Le compte est anonymisé immédiatement et définitivement. Le journal de sécurité conserve l'adresse e-mail jusqu'à 12 mois.</p>
<form method="post" action="actions.php" class="col-md-6" data-confirm="Effacer définitivement ce compte ?">
    <?= Security::csrfField() ?>
    <input type="hidden" name="action" value="effacer">
    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
    <label for="reference" class="form-label">Référence de la demande (mail, ticket)</label>
    <input type="text" id="reference" name="reference" class="form-control mb-1" maxlength="200" required>
    <p class="form-text">N'indiquez pas le nom de la personne : cette référence reste au journal.</p>
    <label for="confirm" class="form-label">Saisissez SUPPRIMER pour confirmer</label>
    <input type="text" id="confirm" name="confirm" class="form-control mb-3" autocomplete="off" required>
    <button type="submit" class="btn btn-danger">Effacer définitivement</button>
</form>
<?php }
include __DIR__ . '/../inc/footer.php'; ?>
