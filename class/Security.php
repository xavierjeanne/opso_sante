<?php
/**
 * Sécurité : mots de passe, verrouillage, jetons, journal, CSRF.
 * Mêmes règles que la plateforme Legallais (DPA, annexe 3).
 */
class Security
{
    const PASSWORD_MIN_LENGTH = 12;
    const MAX_LOGIN_ATTEMPTS  = 5;
    const LOCK_MINUTES        = 15;
    const RESET_TTL           = 3600;       // mot de passe oublié : 1 h
    const INVITATION_TTL      = 3 * 86400;  // création de compte : 3 jours

    /* ---------- Mots de passe ---------- */

    public static function hashPassword(string $plain): string
    {
        return password_hash($plain, PASSWORD_DEFAULT);
    }

    /** Message d'erreur, ou '' si le mot de passe respecte la politique. */
    public static function passwordPolicyError(string $plain): string
    {
        if (mb_strlen($plain) < self::PASSWORD_MIN_LENGTH) {
            return 'Le mot de passe doit comporter au moins ' . self::PASSWORD_MIN_LENGTH . ' caractères.';
        }
        if (str_contains($plain, "\0")) {
            return 'Le mot de passe contient un caractère non autorisé.';
        }
        if (strlen($plain) > 72) { // au-delà, bcrypt ignore la fin
            return 'Le mot de passe est trop long (72 caractères maximum).';
        }
        if (!preg_match('/[a-z]/', $plain) || !preg_match('/[A-Z]/', $plain)
            || !preg_match('/[0-9]/', $plain) || !preg_match('/[^a-zA-Z0-9]/', $plain)) {
            return 'Le mot de passe doit contenir au moins une majuscule, une minuscule, un chiffre et un caractère spécial.';
        }
        return '';
    }

    /* ---------- Verrouillage ---------- */

    /** Minutes restantes avant déverrouillage, 0 si le compte n'est pas verrouillé. */
    public static function minutesVerrouillage(string $email): int
    {
        $debut = Connexion::run('SELECT date_blocage FROM user_session WHERE username = ?', [$email])->fetchColumn();
        if (!$debut) {
            return 0;
        }
        $reste = strtotime($debut) + self::LOCK_MINUTES * 60 - time();
        if ($reste <= 0) {
            self::resetFailures($email);
            return 0;
        }
        return (int)ceil($reste / 60);
    }

    /** Enregistre un échec ; true si le compte vient d'être verrouillé. */
    public static function registerFailure(string $email): bool
    {
        Connexion::run('INSERT INTO user_session (username, nb_tenta, derniere) VALUES (?, 1, NOW())
                        ON DUPLICATE KEY UPDATE nb_tenta = nb_tenta + 1, derniere = NOW()', [$email]);
        return Connexion::run('UPDATE user_session SET date_blocage = NOW()
                               WHERE username = ? AND nb_tenta >= ? AND date_blocage IS NULL',
                              [$email, self::MAX_LOGIN_ATTEMPTS])->rowCount() > 0;
    }

    public static function resetFailures(string $email): void
    {
        Connexion::run('DELETE FROM user_session WHERE username = ?', [$email]);
    }

    /* ---------- Jetons de choix du mot de passe ---------- */

    /** Crée un jeton (les précédents sont annulés) et retourne sa valeur en clair, à envoyer par e-mail. */
    public static function createResetToken(int $idUser, int $ttl): string
    {
        $token = bin2hex(random_bytes(32));
        self::annulerJetons($idUser);
        Connexion::run('INSERT INTO password_reset (idUser, tokenHash, expires, created) VALUES (?, ?, ?, NOW())',
            [$idUser, hash('sha256', $token), date('Y-m-d H:i:s', time() + $ttl)]);
        return $token;
    }

    public static function annulerJetons(int $idUser): void
    {
        Connexion::run('UPDATE password_reset SET used = 1 WHERE idUser = ? AND used = 0', [$idUser]);
    }

    /** Id de l'utilisateur (actif) auquel appartient le jeton, 0 si le jeton n'est pas valable. */
    public static function userDuJeton(string $token): int
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return 0;
        }
        return (int)Connexion::run('SELECT p.idUser FROM password_reset p JOIN user u ON u.id = p.idUser
                                    WHERE p.tokenHash = ? AND p.used = 0 AND p.expires > NOW() AND u.active = 1',
                                   [hash('sha256', $token)])->fetchColumn();
    }

    /** Consomme le jeton ; retourne l'id utilisateur, 0 si invalide, expiré ou déjà utilisé. */
    public static function consumeResetToken(string $token): int
    {
        $id = self::userDuJeton($token);
        if ($id === 0) {
            return 0;
        }
        $upd = Connexion::run('UPDATE password_reset SET used = 1 WHERE tokenHash = ? AND used = 0', [hash('sha256', $token)]);
        return $upd->rowCount() === 1 ? $id : 0;
    }

    /* ---------- Journal ---------- */

    /** Trace un événement. Jamais de mot de passe ni de contenu saisi dans $details. */
    public static function log(string $action, string $details = '', ?int $idUser = null, ?string $username = null): void
    {
        try {
            Connexion::run('INSERT INTO journal (dateAction, idUser, username, ip, action, details) VALUES (NOW(), ?, ?, ?, ?, ?)', [
                $idUser ?? ($_SESSION['user']['id'] ?? null),
                mb_substr((string)($username ?? $_SESSION['user']['email'] ?? ''), 0, 190),
                substr($_SERVER['REMOTE_ADDR'] ?? 'cli', 0, 45),
                mb_substr($action, 0, 50),
                mb_substr($details, 0, 500),
            ]);
        } catch (Throwable $e) {
            error_log('Security::log ' . $e->getMessage());
        }
    }

    /* ---------- CSRF ---------- */

    public static function csrfField(): string
    {
        $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
        return '<input type="hidden" name="csrf_token" value="' . self::e($_SESSION['csrf_token']) . '">';
    }

    /** Arrête la requête si ce n'est pas un POST accompagné du bon jeton. */
    public static function checkCsrf(): void
    {
        $sent = $_POST['csrf_token'] ?? '';
        if (!is_string($sent) || $sent === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $sent)) {
            self::log('csrf_refuse', basename($_SERVER['SCRIPT_NAME'] ?? ''));
            http_response_code(403);
            exit('Votre session a expiré. Revenez à la page précédente, rechargez-la et recommencez.');
        }
    }

    /* ---------- Divers ---------- */

    public static function e(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

    /** Champ POST texte, nettoyé (jamais un tableau). */
    public static function post(string $champ, int $max = 190): string
    {
        $v = $_POST[$champ] ?? '';
        return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
    }

    /** Champ POST mot de passe : pris tel quel, sans suppression d'espaces. */
    public static function postMotDePasse(string $champ): string
    {
        $v = $_POST[$champ] ?? '';
        return is_string($v) ? $v : '';
    }

    public static function role(): int
    {
        return (int)($_SESSION['user']['role'] ?? 0);
    }

    /** Message affiché une fois sur la page suivante. */
    public static function message(string $texte, string $type = 'success'): void
    {
        $_SESSION['message'] = [$type, $texte];
    }

    public static function rediriger(string $page): never
    {
        header('Location: ' . URLSITE . $page);
        exit;
    }
}
