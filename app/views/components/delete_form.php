<?php
// Variables attendues : $action (URL POST), $csrf, $message (optionnel)
?>
<form method="POST"
      action="<?= htmlspecialchars($action) ?>"
      class="d-inline"
      data-confirm="<?= htmlspecialchars($message ?? 'Confirmer la suppression ?', ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
    <button type="submit" class="btn btn-sm btn-outline-danger"><?= htmlspecialchars($libelle ?? 'Supprimer', ENT_QUOTES, 'UTF-8') ?></button>
</form>