<?php
/* Création du premier administrateur PRN. Inactif dès qu'un compte existe ou si INSTALL_KEY est vide. */
require_once __DIR__ . '/inc/session_init.php';
if (!defined('INSTALL_KEY') || strlen(INSTALL_KEY) < 20 || Connexion::run('SELECT COUNT(*) FROM user')->fetchColumn() > 0) {
    http_response_code(404);
    exit('Page introuvable.');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::checkCsrf();
    $email = User::normaliserEmail(Security::post('email'));
    $mdp   = Security::postMotDePasse('new_pswd');
    if (!hash_equals(INSTALL_KEY, Security::postMotDePasse('cle'))) {
        sleep(1);
        $err = "Clé d'installation incorrecte.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = 'Adresse e-mail incorrecte.';
    } elseif ($mdp !== Security::postMotDePasse('new_pswd2')) {
        $err = 'Les deux mots de passe sont différents.';
    } else {
        $err = Security::passwordPolicyError($mdp);
    }
    if ($err === '') {
        $id = User::enregistrer(0, ['idRole' => User::PRN, 'email' => $email, 'nom' => Security::post('nom', 100),
            'prenom' => Security::post('prenom', 100), 'fonction' => '', 'tel' => '', 'active' => 1]);
        User::changerMotDePasse($id, $mdp);
        Security::log('installation', 'premier administrateur', $id, $email);
        Security::message('Compte administrateur créé. Connectez-vous, puis videz INSTALL_KEY dans la configuration.');
        Security::rediriger('index.php');
    }
    Security::message($err, 'danger');
}
$classbody = 'log';
$titre = 'Installation';
include __DIR__ . '/inc/head.php';
?>
<main class="logblock">
    <img src="images/logo.png" alt="Groupe Opso Santé" class="loglogo">
    <h1>Premier administrateur</h1>
    <?php include __DIR__ . '/inc/message.php'; ?>
    <form method="post">
        <?= Security::csrfField() ?>
        <label for="cle" class="form-label">Clé d'installation (INSTALL_KEY)</label>
        <input type="password" id="cle" name="cle" class="form-control mb-3" autocomplete="off" required>
        <label for="prenom" class="form-label">Prénom</label>
        <input type="text" id="prenom" name="prenom" class="form-control mb-3" maxlength="100" value="<?= Security::e(Security::post('prenom', 100)) ?>" required>
        <label for="nom" class="form-label">Nom</label>
        <input type="text" id="nom" name="nom" class="form-control mb-3" maxlength="100" value="<?= Security::e(Security::post('nom', 100)) ?>" required>
        <label for="email" class="form-label">Adresse e-mail</label>
        <input type="email" id="email" name="email" class="form-control mb-3" maxlength="190" autocomplete="username" value="<?= Security::e(Security::post('email')) ?>" required>
        <?php include __DIR__ . '/inc/champs_mdp.php'; ?>
        <button class="btn btn-lg btn-primary w-100" type="submit">Créer le compte</button>
    </form>
<?php include __DIR__ . '/inc/footer.php'; ?>
