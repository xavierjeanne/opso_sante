<?php
require_once __DIR__ . '/inc/session_init.php';
if (isset($_SESSION['user'])) {
    Security::rediriger(User::accueil());
}
$classbody = 'log';
$titre = 'Connexion';
include __DIR__ . '/inc/head.php';
?>
<main class="logblock">
    <img src="images/logo.png" alt="Groupe Opso Santé" class="loglogo">
    <h1>Identification</h1>
    <?php include __DIR__ . '/inc/message.php'; ?>
    <form method="post" action="actions.php">
        <?= Security::csrfField() ?>
        <input type="hidden" name="action" value="log">
        <label for="email" class="form-label">Adresse e-mail</label>
        <input type="email" id="email" name="email" class="form-control mb-3" maxlength="190" autocomplete="username" required autofocus>
        <label for="pswd" class="form-label">Mot de passe</label>
        <input type="password" id="pswd" name="pswd" class="form-control mb-4" autocomplete="current-password" required>
        <button class="btn btn-lg btn-primary w-100" type="submit">Se connecter</button>
    </form>
    <p class="mt-3 text-center"><a href="forget_pswd.php">J'ai oublié mon mot de passe</a></p>
<?php include __DIR__ . '/inc/footer.php'; ?>
