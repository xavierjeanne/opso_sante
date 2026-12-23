<?php
/** Connexion unique à la base. */
class Connexion
{
    private static ?PDO $dbh = null;

    public static function get(): PDO
    {
        if (self::$dbh === null) {
            try {
                self::$dbh = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASSWORD, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
                // même heure dans PHP et dans MySQL (expiration des jetons, verrouillage)
                self::$dbh->exec("SET time_zone = '" . date('P') . "'");
            } catch (PDOException $e) {
                error_log('Connexion BDD échouée : ' . $e->getMessage()); // jamais affiché
                http_response_code(503);
                exit('Service momentanément indisponible.');
            }
        }
        return self::$dbh;
    }

    /** Exécute une requête préparée. */
    public static function run(string $sql, array $params = []): PDOStatement
    {
        $sth = self::get()->prepare($sql);
        $sth->execute($params);
        return $sth;
    }
}
