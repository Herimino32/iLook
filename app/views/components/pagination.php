<?php
use app\helpers\SearchHelper;

if (($totalPages ?? 0) > 1):
    $debut = max(1, $page - 2);
    $fin   = min($totalPages, $page + 2);
    $lien  = fn(int $p): string => htmlspecialchars(
        SearchHelper::urlListe($configuration, $params, ['page' => $p])
    );
?>
<nav aria-label="Pagination">
    <ul class="pagination justify-content-center">

        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= $lien(max(1, $page - 1)) ?>">Précédent</a>
        </li>

        <?php if ($debut > 1): ?>
            <li class="page-item"><a class="page-link" href="<?= $lien(1) ?>">1</a></li>
            <?php if ($debut > 2): ?>
                <li class="page-item disabled"><span class="page-link">…</span></li>
            <?php endif; ?>
        <?php endif; ?>

        <?php for ($i = $debut; $i <= $fin; $i++): ?>
            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                <a class="page-link" href="<?= $lien($i) ?>"><?= $i ?></a>
            </li>
        <?php endfor; ?>

        <?php if ($fin < $totalPages): ?>
            <?php if ($fin < $totalPages - 1): ?>
                <li class="page-item disabled"><span class="page-link">…</span></li>
            <?php endif; ?>
            <li class="page-item"><a class="page-link" href="<?= $lien($totalPages) ?>"><?= $totalPages ?></a></li>
        <?php endif; ?>

        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= $lien(min($totalPages, $page + 1)) ?>">Suivant</a>
        </li>

    </ul>
</nav>
<?php endif; ?>