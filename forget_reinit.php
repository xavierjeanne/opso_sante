<?php
/* Choix du mot de passe à partir du lien reçu par e-mail (invitation ou oubli). */
require_once __DIR__ . '/inc/session_init.php';
header('Cache-Control: no-store');
$token  = is_string($_GET['t'] ?? null) ? $_GET['t'] : '';
$valide = Security::userDuJeton($token) > 0;
$classbody = 'log';
$titre = 'Choisir mon mot de passe';
include __DIR__ . '/inc/head.php';
?>
<main class="logblock">
    <img src="images/logo.png" alt="Groupe Opso Santé" class="loglogo">
    <h1>Choisir mon mot de passe</h1>
    <?php include __DIR__ . '/inc/message.php'; ?>
    <?php if ($valide) { ?>
    <form method="post" action="actions.php">
        <?= Security::csrfField() ?>
        <input type="hidden" name="action" value="reinit">
        <input type="hidden" name="t" value="<?= Security::e($token) ?>">
        <?php include __DIR__ . '/inc/champs_mdp.php'; ?>
        <button class="btn btn-lg btn-primary w-100" type="submit">Enregistrer</button>
    </form>
    <?php } else { ?>
    <p>Ce lien n'est plus valable : il a expiré ou a déjà servi.</p>
    <p><a href="forget_pswd.php">Demander un nouveau lien</a></p>
    <?php } ?>
<?php include __DIR__ . '/inc/footer.php'; ?>
