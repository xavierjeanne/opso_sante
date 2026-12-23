<?php
require_once __DIR__ . '/inc/session.php';
$u = User::open($_SESSION['user']['id']);
$titre = 'Mon profil';
include __DIR__ . '/inc/head.php';
include __DIR__ . '/inc/header.php';
?>
<h1>Mon profil</h1>
<div class="row g-5">
    <div class="col-lg-6">
        <h2>Mes informations</h2>
        <dl class="fiche">
            <?php foreach (['Prénom' => 'prenom', 'Nom' => 'nom', 'Fonction' => 'fonction', 'E-mail' => 'email', 'Téléphone' => 'tel'] as $libelle => $champ) { ?>
            <dt><?= $libelle ?></dt><dd><?= $u[$champ] !== '' ? Security::e($u[$champ]) : 'Non renseigné' ?></dd>
            <?php } ?>
        </dl>
        <h2>Mes données personnelles</h2>
        <p>Le fichier contient votre profil et l'historique de vos connexions.</p>
        <p><a href="mes_donnees.php" class="btn btn-outline-dark"><i class="fa-solid fa-download" aria-hidden="true"></i> Télécharger mes données</a></p>
        <p>Pour faire corriger ou effacer vos données, écrivez à
            <?php if (RGPD_CONTACT !== '') { ?><a href="mailto:<?= Security::e(RGPD_CONTACT) ?>"><?= Security::e(RGPD_CONTACT) ?></a>.<?php } else { ?>votre administrateur Opso Santé.<?php } ?></p>
    </div>
    <div class="col-lg-6">
        <h2>Changer mon mot de passe</h2>
        <form method="post" action="actions.php">
            <?= Security::csrfField() ?>
            <input type="hidden" name="action" value="changepswd">
            <label for="old_pswd" class="form-label">Mot de passe actuel</label>
            <input type="password" id="old_pswd" name="old_pswd" class="form-control mb-3" autocomplete="current-password" required>
            <?php include __DIR__ . '/inc/champs_mdp.php'; ?>
            <button class="btn btn-primary" type="submit">Modifier mon mot de passe</button>
        </form>
    </div>
</div>
<?php include __DIR__ . '/inc/footer.php'; ?>
