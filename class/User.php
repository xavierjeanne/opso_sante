<?php
/** Comptes de la plateforme. */
class User
{
    const PRN         = 1;
    const CLIENT      = 2;
    const UTILISATEUR = 3;

    const ROLES = [
        self::PRN         => 'Administrateur PRN',
        self::CLIENT      => 'Administrateur Opso Santé',
        self::UTILISATEUR => 'Utilisateur',
    ];

    public static function open(int $id): ?array
    {
        return Connexion::run('SELECT * FROM user WHERE id = ? AND dateEffacement IS NULL', [$id])->fetch() ?: null;
    }

    public static function openByEmail(string $email): ?array
    {
        return Connexion::run('SELECT * FROM user WHERE email = ? AND dateEffacement IS NULL', [$email])->fetch() ?: null;
    }

    public static function normaliserEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /* ---------- Connexion ---------- */

    /** Vérifie l'adresse et le mot de passe ; retourne le compte actif ou null. */
    public static function verifier(string $email, string $motDePasse): ?array
    {
        $u = self::openByEmail($email);
        // Même temps de calcul pour une adresse inconnue : on ne révèle pas quels comptes existent
        $hash = $u['pswd'] ?? password_hash('compte inexistant', PASSWORD_DEFAULT);
        $ok = password_verify($motDePasse, $hash);
        if (!$ok || !$u || $u['pswd'] === null || !$u['active']) {
            return null;
        }
        if (password_needs_rehash($u['pswd'], PASSWORD_DEFAULT)) {
            $u['pswd'] = Security::hashPassword($motDePasse);
            Connexion::run('UPDATE user SET pswd = ? WHERE id = ?', [$u['pswd'], $u['id']]);
        }
        return $u;
    }

    /**
     * Ouvre la session d'un compte déjà authentifié : SEUL point d'entrée dans la plateforme.
     * La future connexion depuis l'extranet retrouvera le compte par idExterne,
     * puis appellera cette méthode avec $origine = 'extranet'.
     */
    public static function ouvrirSession(array $u, string $origine = 'mot de passe'): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'        => (int)$u['id'],
            'email'     => $u['email'],
            'role'      => (int)$u['idRole'],
            'nom'       => trim($u['prenom'] . ' ' . $u['nom']),
            'empreinte' => self::empreinte($u),
        ];
        $_SESSION['last_activity'] = time();
        Connexion::run('UPDATE user SET derniereConnexion = NOW() WHERE id = ?', [$u['id']]);
        Security::log('login_ok', $origine);
    }

    /** Change avec le mot de passe : ferme les sessions ouvertes sur les autres appareils. */
    public static function empreinte(array $u): string
    {
        return hash('sha256', $u['id'] . '|' . $u['pswd']);
    }

    /** Page d'arrivée selon le rôle. */
    public static function accueil(): string
    {
        return Security::role() === self::PRN ? 'back/index.php' : 'home.php';
    }

    public static function changerMotDePasse(int $id, string $motDePasse): void
    {
        Connexion::run('UPDATE user SET pswd = ? WHERE id = ?', [Security::hashPassword($motDePasse), $id]);
        Security::annulerJetons($id);
    }

    /* ---------- Gestion ---------- */

    /** Rôles que l'administrateur connecté peut voir et attribuer. */
    public static function rolesGerables(): array
    {
        return match (Security::role()) {
            self::PRN    => [self::PRN, self::CLIENT, self::UTILISATEUR],
            self::CLIENT => [self::CLIENT, self::UTILISATEUR],
            default      => [],
        };
    }

    /** Compte que l'administrateur connecté a le droit de gérer, sinon null. */
    public static function openGerable(int $id): ?array
    {
        $u = self::open($id);
        return $u && in_array((int)$u['idRole'], self::rolesGerables(), true) ? $u : null;
    }

    /** @return array{0: array, 1: int} lignes de la page et nombre total */
    public static function rechercher(string $search, int $page, int $parPage): array
    {
        $roles = self::rolesGerables();
        if (!$roles) {
            return [[], 0];
        }
        $where  = 'dateEffacement IS NULL AND idRole IN (' . implode(',', $roles) . ')';
        $params = [];
        if ($search !== '') {
            $where .= " AND CONCAT_WS(' ', prenom, nom, prenom, email, fonction) LIKE ?";
            $params[] = '%' . addcslashes($search, '\\%_') . '%';
        }
        $total = (int)Connexion::run("SELECT COUNT(*) FROM user WHERE $where", $params)->fetchColumn();
        $debut = max(0, ($page - 1) * $parPage);
        $lignes = Connexion::run("SELECT * FROM user WHERE $where ORDER BY nom, prenom, id LIMIT $parPage OFFSET $debut", $params)->fetchAll();
        return [$lignes, $total];
    }

    /** Crée (id = 0) ou modifie un compte. $d : idRole, email, nom, prenom, fonction, tel, active. */
    public static function enregistrer(int $id, array $d): int
    {
        $v = [$d['idRole'], $d['email'], $d['nom'], $d['prenom'], $d['fonction'], $d['tel'], $d['active']];
        if ($id === 0) {
            Connexion::run('INSERT INTO user (idRole, email, nom, prenom, fonction, tel, active, created)
                            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())', $v);
            return (int)Connexion::get()->lastInsertId();
        }
        // la date de désactivation démarre le délai de 30 jours ; elle s'efface si le compte est réactivé
        Connexion::run('UPDATE user SET idRole = ?, email = ?, nom = ?, prenom = ?, fonction = ?, tel = ?, active = ?,
                        dateDesactivation = IF(? = 1, NULL, COALESCE(dateDesactivation, NOW())) WHERE id = ?',
                       [...$v, $d['active'], $id]);
        if (!$d['active']) {
            Security::annulerJetons($id);
        }
        return $id;
    }

    /** Envoie le lien de choix du mot de passe (invitation ou mot de passe oublié). */
    public static function envoyerLien(array $u, bool $invitation): bool
    {
        $token = Security::createResetToken((int)$u['id'], $invitation ? Security::INVITATION_TTL : Security::RESET_TTL);
        $lien  = Security::e(URLSITE . 'forget_reinit.php?t=' . $token);
        if ($invitation) {
            $sujet = 'Votre accès à la plateforme ' . SOCIETE;
            $corps = '<p>Bonjour ' . Security::e($u['prenom']) . ',</p>'
                . '<p>Un compte a été créé pour vous sur la plateforme ' . SOCIETE . '. Votre identifiant est votre adresse e-mail.</p>'
                . '<p><a href="' . $lien . '">Choisir mon mot de passe</a></p><p>Ce lien est valable 3 jours et ne sert qu\'une fois.</p>';
        } else {
            $sujet = 'Réinitialisation de votre mot de passe';
            $corps = '<p>Bonjour ' . Security::e($u['prenom']) . ',</p>'
                . '<p>Une réinitialisation de votre mot de passe a été demandée.</p>'
                . '<p><a href="' . $lien . '">Choisir un nouveau mot de passe</a></p><p>Ce lien est valable 1 heure et ne sert qu\'une fois.'
                . ' Si vous n\'êtes pas à l\'origine de cette demande, ignorez ce message.</p>';
        }
        return MailSmtp::envoyer($u['email'], $sujet, $corps);
    }
}
