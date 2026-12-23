<?php
/* Information des utilisateurs (RGPD art. 13). À tenir à jour à chaque nouvelle fonctionnalité. */
require_once __DIR__ . '/inc/session_init.php';
$titre = 'Politique de confidentialité';
$ou = static fn(string $v): string => $v !== '' ? Security::e($v) : '<mark>[à compléter]</mark>';
include __DIR__ . '/inc/head.php';
?>
<main class="container py-4 texte">
<p><a href="index.php">Retour</a></p>
<h1>Politique de confidentialité</h1>
<p>Cette page explique comment sont traitées les données personnelles des utilisateurs de la plateforme <?= SOCIETE ?>.</p>

<h2>Qui traite vos données ?</h2>
<p><b>Responsable du traitement :</b> <?= $ou(CLIENT_IDENTITE) ?>. Il décide de l'usage de la plateforme et des personnes qui y ont accès.</p>
<p><b>Sous-traitant :</b> PRN (Publi Routage Normand), SAS, 28 rue du Poirier, 14650 Carpiquet, qui édite la plateforme et agit sur instruction du responsable du traitement.</p>

<h2>Quelles données, pourquoi, combien de temps ?</h2>
<div class="table-responsive">
<table class="table table-bordered">
<thead><tr><th>Usage</th><th>Données</th><th>Conservation</th></tr></thead>
<tbody>
<tr><td>Votre compte</td><td>Nom, prénom, e-mail, téléphone, fonction, rôle, mot de passe (sous forme d'empreinte irréversible)</td>
    <td>Durée du compte, puis effacement <?= DonneesPersonnelles::DELAI_EFFACEMENT_JOURS ?> jours après sa désactivation</td></tr>
<tr><td>Sécurité</td><td>Journal des connexions et des actions : adresse e-mail, date, adresse IP, action</td><td>12 mois</td></tr>
</tbody>
</table>
</div>
<p>Ces traitements reposent sur l'intérêt légitime du responsable du traitement à fournir un outil professionnel à ses collaborateurs et à en assurer la sécurité.
Aucune décision automatisée n'est prise à votre égard. La plateforme n'est pas destinée à recevoir des données de santé.</p>

<h2>Qui reçoit vos données ?</h2>
<ul>
<li>Les administrateurs de la plateforme, chez Opso Santé et chez PRN ;</li>
<li>l'hébergeur : <?= $ou(HEBERGEUR) ?> ;</li>
<li>le service d'envoi des e-mails : <?= $ou(PRESTATAIRE_MAIL) ?>.</li>
</ul>

<h2>Cookies</h2>
<p>La plateforme utilise un seul cookie, celui de votre session, nécessaire à la connexion et supprimé à la fermeture du navigateur.
Il n'y a ni publicité, ni mesure d'audience, ni contenu chargé depuis un autre site.</p>

<h2>Vos droits</h2>
<p>Vous pouvez demander l'accès à vos données, leur rectification, leur effacement ou la limitation de leur traitement, et vous opposer à leur traitement.
La page « Mon profil » vous permet de télécharger vos données.</p>
<p>Adressez vos demandes à <?= $ou(RGPD_CONTACT) ?>. Question technique sur la plateforme : <?= Security::e(RGPD_CONTACT_PRN) ?>.</p>
<p>Vous pouvez aussi adresser une réclamation à la <a href="https://www.cnil.fr/fr/plaintes" target="_blank" rel="noopener">CNIL</a>.</p>
<?php include __DIR__ . '/inc/footer.php'; ?>
