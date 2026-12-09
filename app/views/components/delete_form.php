<?php
// Variables attendues : $action (URL POST), $csrf, $message (optionnel)
?>
<form method="POST"
      action="<?= htmlspecialchars($action) ?>"
      class="d-inline"
      onsubmit="return confirm(<?= htmlspecialchars(json_encode($message ?? 'Confirmer la suppression ?'), ENT_QUOTES) ?>);">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
    <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
</form>