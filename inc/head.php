<?php $classbody ??= ''; $titre ??= ''; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $titre !== '' ? Security::e($titre) . ' - ' : '' ?>Opso Santé</title>
    <link rel="icon" type="image/png" href="<?= URLSITE ?>images/logo.png">
    <link rel="stylesheet" href="<?= URLSITE ?>vendor/bootstrap-5.3.8/bootstrap.min.css">
    <link rel="stylesheet" href="<?= URLSITE ?>vendor/fontawesome-6.7.2/css/all.min.css">
    <link rel="stylesheet" href="<?= URLSITE ?>css/custom.css">
    <script src="<?= URLSITE ?>vendor/jquery-3.7.1/jquery.min.js" defer></script>
    <script src="<?= URLSITE ?>vendor/bootstrap-5.3.8/bootstrap.bundle.min.js" defer></script>
    <script src="<?= URLSITE ?>js/custom.js" defer></script>
</head>
<body class="<?= Security::e($classbody) ?>">
