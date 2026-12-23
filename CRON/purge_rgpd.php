<?php
/**
 * Purge des données personnelles. Ligne de commande uniquement :
 *   php CRON/purge_rgpd.php             simulation, ne supprime rien
 *   php CRON/purge_rgpd.php --execute   suppression effective
 * Crontab conseillée : 0 3 * * * php <racine>/CRON/purge_rgpd.php --execute
 *
 * À COMPLÉTER à chaque nouvelle fonctionnalité qui enregistre des données sur une personne.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI uniquement.');
}
require __DIR__ . '/../inc/conf.php';

$execute = in_array('--execute', $argv, true);
$resume  = [];
$erreurs = 0;

// 1. Comptes désactivés depuis plus de 30 jours
$comptes = Connexion::run('SELECT * FROM user WHERE active = 0 AND dateEffacement IS NULL AND dateDesactivation < NOW() - INTERVAL '
    . DonneesPersonnelles::DELAI_EFFACEMENT_JOURS . ' DAY')->fetchAll();
foreach ($execute ? $comptes : [] as $u) {
    DonneesPersonnelles::effacer($u);
    Security::log('donnees_effacees', 'id=' . $u['id'] . ' ; compte désactivé depuis 30 jours', null, 'cron');
}
$resume[] = 'comptes=' . count($comptes);

// 2. Lignes périmées
foreach ([
    'password_reset' => 'expires < NOW() - INTERVAL 30 DAY',
    'user_session'   => 'derniere < NOW() - INTERVAL 30 DAY',
    'journal'        => 'dateAction < NOW() - INTERVAL 12 MONTH',
] as $table => $condition) {
    $n = $execute
        ? Connexion::run("DELETE FROM $table WHERE $condition")->rowCount()
        : (int)Connexion::run("SELECT COUNT(*) FROM $table WHERE $condition")->fetchColumn();
    $resume[] = "$table=$n";
}

// 3. E-mails écrits par l'environnement de développement (contiennent des liens d'accès)
$n = 0;
foreach (glob(DIR_ABSO . 'logs/mails/*.html') ?: [] as $f) {
    if (filemtime($f) < time() - 7 * 86400) {
        $n++;
        if ($execute && !unlink($f)) {
            $erreurs++;
        }
    }
}
$resume[] = "mails=$n";

$texte = implode(', ', $resume) . ($erreurs ? ", erreurs=$erreurs" : '');
echo '[' . date('Y-m-d H:i:s') . '] ' . ($execute ? 'EXECUTION' : 'SIMULATION') . " : $texte\n";
Security::log($execute ? 'purge' : 'purge_simulation', $texte, null, 'cron');
exit($erreurs ? 1 : 0);
