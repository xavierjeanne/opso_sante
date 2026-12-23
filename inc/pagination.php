<?php
/** Attend $page, $total, $parPage et $filtres (paramètres d'URL à conserver). */
$__pages = max(1, (int)ceil($total / $parPage));
if ($__pages > 1) { ?>
<nav aria-label="Pagination"><ul class="pagination justify-content-center">
    <?php for ($__p = 1; $__p <= $__pages; $__p++) {
        if ($__p !== 1 && $__p !== $__pages && abs($__p - $page) > 2) {
            if (abs($__p - $page) === 3) { ?><li class="page-item disabled"><span class="page-link">…</span></li><?php }
            continue;
        } ?>
    <li class="page-item<?= $__p === $page ? ' active' : '' ?>"><a class="page-link" href="?<?= Security::e(http_build_query($filtres + ['page' => $__p])) ?>"><?= $__p ?></a></li>
    <?php } ?>
</ul></nav>
<?php } ?>
