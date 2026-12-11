<h1>Demander un devis</h1>
<?php if ($erreurs !== []): ?>
	<div role="alert"><ul><?php foreach ($erreurs as $erreur): ?><li><?= htmlspecialchars((string) $erreur, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<?php if (!$clientAssocie): ?>
	<p role="alert">Aucun profil client n’est associé à votre compte.</p>
<?php else: ?>
	<p>Le gestionnaire étudiera votre demande et préparera les produits et les montures proposés.</p>
	<form method="post" action="/devis">
		<input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
		<label for="note_demande">Votre besoin ou vos précisions</label>
		<textarea id="note_demande" name="note_demande" rows="5"><?= htmlspecialchars($note, ENT_QUOTES, 'UTF-8') ?></textarea>
		<button type="submit">Envoyer la demande de devis</button>
	</form>
<?php endif; ?>
<p><a href="/devis">Retour aux devis</a></p>
