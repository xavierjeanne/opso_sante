<?php
/**
 * Droits des personnes (RGPD art. 15, 17 et 20).
 * À COMPLÉTER à chaque nouvelle fonctionnalité qui enregistre des données sur une personne :
 * l'export et l'effacement doivent couvrir toutes les tables et tous les fichiers.
 */
class DonneesPersonnelles
{
    const DELAI_EFFACEMENT_JOURS = 30; // après désactivation du compte

    public static function export(array $u): array
    {
        return [
            'plateforme'  => SOCIETE,
            'date_export' => date('c'),
            'compte'      => [
                'nom' => $u['nom'], 'prenom' => $u['prenom'], 'email' => $u['email'],
                'telephone' => $u['tel'], 'fonction' => $u['fonction'],
                'role' => User::ROLES[(int)$u['idRole']] ?? '',
                'identifiant_extranet' => $u['idExterne'],
                'compte_actif' => (bool)$u['active'],
                'cree_le' => $u['created'], 'derniere_connexion' => $u['derniereConnexion'],
                'desactive_le' => $u['dateDesactivation'],
            ],
            'journal' => Connexion::run('SELECT dateAction AS date, ip, action, details FROM journal
                                         WHERE idUser = ? ORDER BY id', [$u['id']])->fetchAll(),
        ];
    }

    /** Envoie l'export en téléchargement et termine la requête. */
    public static function telecharger(array $u): never
    {
        $json = json_encode(self::export($u), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="donnees-personnelles-' . (int)$u['id'] . '-' . date('Ymd') . '.json"');
        header('Cache-Control: no-store');
        exit($json);
    }

    /** Efface tout ce qui identifie la personne ; la ligne reste, anonyme, pour les futurs rattachements. */
    public static function effacer(array $u): void
    {
        $dbh = Connexion::get();
        $dbh->beginTransaction();
        try {
            Connexion::run("UPDATE user SET email = CONCAT('efface-', id, '@invalid'), pswd = NULL, nom = '', prenom = '',
                            fonction = '', tel = '', idExterne = NULL, active = 0,
                            dateDesactivation = COALESCE(dateDesactivation, NOW()), dateEffacement = NOW() WHERE id = ?", [$u['id']]);
            Connexion::run('DELETE FROM password_reset WHERE idUser = ?', [$u['id']]);
            Connexion::run('DELETE FROM user_session WHERE username = ?', [$u['email']]);
            $dbh->commit();
        } catch (Throwable $e) {
            $dbh->rollBack();
            throw $e;
        }
    }
}
