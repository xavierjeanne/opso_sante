# Plateforme Opso Santé

PHP 8.2+ / MySQL ou MariaDB, sans framework. Même organisation que les plateformes Legallais et Cotral.

- racine : connexion et front client ; `actions.php` traite les formulaires
- `back/` : back-office (administrateurs PRN et Opso Santé)
- `class/`, `inc/` : classes, configuration, sessions, gabarits
- `CRON/purge_rgpd.php` : purge des données (simulation sans `--execute`)

## Installation

1. Créer une base `utf8mb4`, importer `back/sql/01-socle.sql`, puis `02-journal-triggers.sql` avec un compte administrateur MySQL.
2. Copier `inc/conf.local.php.example` en `inc/conf.local.php` et le remplir, `INSTALL_KEY` comprise.
3. Ouvrir `installation.php` pour créer le premier administrateur PRN, puis vider `INSTALL_KEY`.
4. En production : `ENVIR` à `prod`, `URLSITE` en https, configuration hors du dossier web, purge dans la crontab.

## À chaque nouvelle fonctionnalité qui enregistre des données sur une personne

Compléter `class/DonneesPersonnelles.php` (export, effacement), `CRON/purge_rgpd.php` (durée) et `confidentialite.php` (information).

## Connexion depuis l'extranet (à venir)

Retrouver le compte par `user.idExterne`, puis appeler `User::ouvrirSession($u, 'extranet')`.
