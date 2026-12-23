<?php
/* Traitement des formulaires publics et du front client. */
require_once __DIR__ . '/inc/session_init.php';
Security::checkCsrf();

switch (Security::post('action')) {

    case 'log':
        $email = User::normaliserEmail(Security::post('email'));
        $attente = Security::minutesVerrouillage($email);
        if ($attente > 0) {
            Security::log('login_verrouille', '', null, $email);
            Security::message("Trop d'essais. Réessayez dans $attente min ou réinitialisez votre mot de passe.", 'danger');
            Security::rediriger('index.php');
        }
        $u = User::verifier($email, Security::postMotDePasse('pswd'));
        if ($u === null) {
            $verrou = Security::registerFailure($email);
            Security::log($verrou ? 'compte_verrouille' : 'login_echec', '', null, $email);
            Security::message($verrou
                ? "Trop d'essais. Réessayez dans " . Security::LOCK_MINUTES . ' min ou réinitialisez votre mot de passe.'
                : 'Adresse e-mail ou mot de passe incorrect.', 'danger');
            Security::rediriger('index.php');
        }
        Security::resetFailures($email);
        User::ouvrirSession($u);
        Security::rediriger(User::accueil());

    case 'forget':
        $email = User::normaliserEmail(Security::post('email'));
        $u = User::openByEmail($email);
        if ($u && $u['active']) {
            // une demande par minute au plus, pour ne pas servir à inonder une boîte
            $recent = Connexion::run('SELECT COUNT(*) FROM password_reset WHERE idUser = ? AND used = 0 AND created > NOW() - INTERVAL 1 MINUTE', [$u['id']])->fetchColumn();
            if (!$recent) {
                $ok = User::envoyerLien($u, false);
                Security::log($ok ? 'mdp_oublie' : 'mdp_oublie_mail_echec', '', (int)$u['id'], $email);
            }
        }
        // même réponse dans tous les cas : on ne révèle pas quels comptes existent
        Security::message('Si un compte existe pour cette adresse, un lien vient de vous être envoyé. Pensez à vérifier vos courriers indésirables.');
        Security::rediriger('index.php');

    case 'reinit':
        $token = Security::post('t');
        $mdp   = Security::postMotDePasse('new_pswd');
        $err   = $mdp !== Security::postMotDePasse('new_pswd2') ? 'Les deux mots de passe sont différents.' : Security::passwordPolicyError($mdp);
        if ($err !== '') {
            Security::message($err, 'danger');
            Security::rediriger('forget_reinit.php?t=' . urlencode($token));
        }
        $id = Security::consumeResetToken($token);
        if ($id === 0) {
            Security::message("Ce lien n'est plus valable. Demandez-en un nouveau.", 'danger');
            Security::rediriger('forget_pswd.php');
        }
        $u = User::open($id);
        User::changerMotDePasse($id, $mdp);
        Security::resetFailures($u['email']);
        Security::log('mdp_reinitialise', '', $id, $u['email']);
        Security::message('Mot de passe enregistré. Vous pouvez vous connecter.');
        Security::rediriger('index.php');

    case 'changepswd':
        if (!isset($_SESSION['user'])) {
            Security::rediriger('index.php');
        }
        $u     = User::open($_SESSION['user']['id']);
        $email = $u['email'];
        $mdp   = Security::postMotDePasse('new_pswd');
        if (Security::minutesVerrouillage($email) > 0) {
            $err = "Trop d'essais. Réessayez plus tard.";
        } elseif (!password_verify(Security::postMotDePasse('old_pswd'), (string)$u['pswd'])) {
            Security::registerFailure($email);
            Security::log('mdp_change_echec');
            $err = 'Le mot de passe actuel est incorrect.';
        } elseif ($mdp !== Security::postMotDePasse('new_pswd2')) {
            $err = 'Les deux mots de passe sont différents.';
        } else {
            $err = Security::passwordPolicyError($mdp);
        }
        if ($err !== '') {
            Security::message($err, 'danger');
            Security::rediriger('profile.php');
        }
        User::changerMotDePasse((int)$u['id'], $mdp);
        Security::resetFailures($email);
        session_regenerate_id(true);
        $_SESSION['user']['empreinte'] = User::empreinte(User::open((int)$u['id'])); // cette session reste ouverte, les autres se ferment
        Security::log('mdp_change');
        Security::message('Votre mot de passe est modifié.');
        Security::rediriger('profile.php');

    default:
        Security::rediriger('index.php');
}
