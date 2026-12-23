<?php
/** En-tête commun au front et au back-office. $menu : [page, icône, libellé]. */
$__page = basename($_SERVER['SCRIPT_NAME']);
$__back = basename(dirname($_SERVER['SCRIPT_NAME'])) === 'back';
?>
<header class="headtop">
    <div class="container d-flex flex-wrap align-items-center gap-3">
        <a href="<?= URLSITE . User::accueil() ?>"><img src="<?= URLSITE ?>images/logo.png" class="logo" alt="Groupe Opso Santé"></a>
        <nav class="mainnav" aria-label="Navigation principale">
            <?php foreach ($menu as [$__lien, $__icone, $__libelle]) { ?>
            <a href="<?= URLSITE . $__lien ?>"<?= basename($__lien) === $__page && str_starts_with($__lien, 'back/') === $__back ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid <?= $__icone ?>" aria-hidden="true"></i> <?= Security::e($__libelle) ?></a>
            <?php } ?>
        </nav>
        <div class="ms-auto d-flex align-items-center gap-2">
            <a href="<?= URLSITE ?>profile.php" class="profil"><i class="fa-solid fa-user" aria-hidden="true"></i> <?= Security::e($_SESSION['user']['nom'] !== '' ? $_SESSION['user']['nom'] : 'Mon profil') ?></a>
            <form method="post" action="<?= URLSITE ?>inc/logout.php">
                <?= Security::csrfField() ?>
                <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> Déconnexion</button>
            </form>
        </div>
    </div>
</header>
<main class="container py-4">
<?php include __DIR__ . '/message.php'; ?>
