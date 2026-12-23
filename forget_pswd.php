<?php
require_once __DIR__ . '/inc/session_init.php';
$classbody = 'log';
$titre = 'Mot de passe oublié';
include __DIR__ . '/inc/head.php';
?>
<main class="logblock">
    <img src="images/logo.png" alt="Groupe Opso Santé" class="loglogo">
    <h1>Mot de passe oublié</h1>
    <?php include __DIR__ . '/inc/message.php'; ?>
    <p>Indiquez votre adresse e-mail : vous recevrez un lien pour choisir un nouveau mot de passe.</p>
    <form method="post" action="actions.php">
        <?= Security::csrfField() ?>
        <input type="hidden" name="action" value="forget">
        <label for="email" class="form-label">Adresse e-mail</label>
        <input type="email" id="email" name="email" class="form-control mb-4" maxlength="190" autocomplete="username" required autofocus>
        <button class="btn btn-lg btn-primary w-100" type="submit">Recevoir le lien</button>
    </form>
    <p class="mt-3 text-center"><a href="index.php">Retour à la connexion</a></p>
<?php include __DIR__ . '/inc/footer.php'; ?>
