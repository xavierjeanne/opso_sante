<?php if (isset($_SESSION['message'])) { [$__type, $__texte] = $_SESSION['message']; unset($_SESSION['message']); ?>
<div class="alert alert-<?= Security::e($__type) ?> alert-dismissible" role="alert">
    <?= Security::e($__texte) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
</div>
<?php } ?>
