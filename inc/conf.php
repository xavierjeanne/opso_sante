<?php
/*
 * Configuration commune. Les secrets et l'environnement sont dans un fichier local non versionné
 * (modèle : inc/conf.local.php.example).
 */
$__conf = null;
foreach (array(
    (string)getenv('OPSO_SANTE_CONF'),
    dirname(__DIR__, 2) . '/private/opso_sante.conf.php',
    '/etc/opso_sante/opso_sante.conf.php',
    __DIR__ . '/conf.local.php',
) as $__f) {
    if ($__f !== '' && @is_file($__f)) { // @ : open_basedir peut interdire certains dossiers
        $__conf = $__f;
        break;
    }
}
if ($__conf === null) {
    http_response_code(500);
    error_log('Opso Santé : configuration locale introuvable');
    exit('Configuration manquante.');
}
require_once $__conf;
unset($__conf, $__f);

error_reporting(E_ALL);
ini_set('display_errors', ENVIR === 'dev' ? '1' : '0');
ini_set('log_errors', '1');
date_default_timezone_set('Europe/Paris');
mb_internal_encoding('UTF-8');

define('SOCIETE', 'OPSO SANTÉ');
define('DIR_ABSO', dirname(__DIR__) . '/');

/*
 * Mentions RGPD (confidentialite.php). Une valeur vide s'affiche « à compléter ».
 * Surchargeables dans la configuration locale.
 */
defined('CLIENT_IDENTITE')  || define('CLIENT_IDENTITE', '');   // raison sociale, forme, adresse, RCS
defined('RGPD_CONTACT')     || define('RGPD_CONTACT', '');      // e-mail du DPO ou référent d'Opso Santé
defined('RGPD_CONTACT_PRN') || define('RGPD_CONTACT_PRN', 'rgpd@prn.fr');
defined('HEBERGEUR')        || define('HEBERGEUR', '');         // hébergeur de production et pays
defined('PRESTATAIRE_MAIL') || define('PRESTATAIRE_MAIL', '');  // service d'envoi des e-mails

/* Classes : chargées à la demande depuis class/ */
spl_autoload_register(static function (string $classe): void {
    if (preg_match('/^[A-Za-z_]+$/', $classe) && is_file(DIR_ABSO . 'class/' . $classe . '.php')) {
        require DIR_ABSO . 'class/' . $classe . '.php';
    }
});
