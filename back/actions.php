<?php
/* Traitement des formulaires du back-office. */
require_once __DIR__ . '/../inc/session_admin.php';
Security::checkCsrf();
$id = (int)Security::post('id');

switch (Security::post('action')) {

    case 'edituser':
        $avant = $id > 0 ? User::openGerable($id) : null;
        if ($id !== 0 && !$avant) {
            Security::message('Utilisateur introuvable.', 'danger');
            Security::rediriger('back/users.php');
        }
        $moi = $id === $_SESSION['user']['id'];
        $d = [
            'idRole'   => $moi ? (int)$avant['idRole'] : (int)Security::post('idRole'),
            'email'    => User::normaliserEmail(Security::post('email')),
            'nom'      => Security::post('nom', 100),
            'prenom'   => Security::post('prenom', 100),
            'fonction' => Security::post('fonction', 150),
            'tel'      => Security::post('tel', 30),
            // on ne peut ni se désactiver soi-même, ni créer un compte désactivé
            'active'   => $id === 0 || $moi || isset($_POST['active']) ? 1 : 0,
        ];
        $err = '';
        if (!in_array($d['idRole'], User::rolesGerables(), true)) {
            $err = 'Rôle non autorisé.';
        } elseif ($d['nom'] === '' || $d['prenom'] === '') {
            $err = 'Le nom et le prénom sont obligatoires.';
        } elseif (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $err = 'Adresse e-mail incorrecte.';
        } else {
            try {
                $nouvelId = User::enregistrer($id, $d);
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? 0) !== 1062) {
                    throw $e;
                }
                $err = 'Un compte existe déjà avec cette adresse e-mail.';
            }
        }
        if ($err !== '') {
            $_SESSION['saisie'] = ['id' => $id, 'valeurs' => $d];
            Security::message($err, 'danger');
            Security::rediriger('back/users_edit.php' . ($id ? "?id=$id" : ''));
        }
        if ($id === 0) {
            $envoye = User::envoyerLien(User::open($nouvelId), true);
            Security::log('user_cree', "id=$nouvelId ; rôle={$d['idRole']}");
            Security::message($envoye ? 'Compte créé, invitation envoyée.'
                : "Compte créé, mais l'invitation n'a pas pu être envoyée. Renvoyez-la depuis la fiche.", $envoye ? 'success' : 'warning');
        } else {
            $modifs = [];
            foreach ($d as $champ => $valeur) {
                if ((string)$avant[$champ] !== (string)$valeur) {
                    $modifs[] = $champ; // le nom du champ seulement, jamais la donnée
                }
            }
            Security::log('user_modifie', "id=$id ; champs=" . implode(',', $modifs));
            Security::message('Modifications enregistrées.');
        }
        Security::rediriger('back/users.php');

    case 'inviter':
        $u = User::openGerable($id);
        if (!$u || !$u['active']) {
            Security::message('Utilisateur introuvable ou désactivé.', 'danger');
            Security::rediriger('back/users.php');
        }
        $envoye = User::envoyerLien($u, $u['pswd'] === null);
        Security::log($envoye ? 'lien_mdp_envoye' : 'lien_mdp_echec', "id=$id");
        Security::message($envoye ? 'Lien envoyé.' : "Le lien n'a pas pu être envoyé. Vérifiez la configuration des e-mails.", $envoye ? 'success' : 'danger');
        Security::rediriger("back/users_edit.php?id=$id");

    case 'effacer':
    case 'exporter':
        // Droits des personnes : PRN seulement, sur demande écrite d'Opso Santé
        $u = Security::role() === User::PRN ? User::openGerable($id) : null;
        if (!$u) {
            http_response_code(403);
            exit('Accès refusé.');
        }
        if (Security::post('action') === 'exporter') {
            Security::log('donnees_exportees', "id=$id (back-office)");
            DonneesPersonnelles::telecharger($u);
        }
        $reference = Security::post('reference', 200);
        if ($id === $_SESSION['user']['id']) {
            $err = 'Vous ne pouvez pas effacer votre propre compte.';
        } elseif ($reference === '') {
            $err = 'Indiquez la référence de la demande.';
        } elseif (Security::post('confirm') !== 'SUPPRIMER') {
            $err = 'Saisissez SUPPRIMER en majuscules pour confirmer.';
        } else {
            DonneesPersonnelles::effacer($u);
            Security::log('donnees_effacees', "id=$id ; référence=$reference");
            Security::message("Compte n° $id effacé. Pensez à confirmer l'exécution à Opso Santé.");
            Security::rediriger('back/users.php');
        }
        Security::message($err, 'danger');
        Security::rediriger("back/users_rgpd.php?id=$id");

    default:
        Security::rediriger('back/index.php');
}
