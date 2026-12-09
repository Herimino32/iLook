<h1>Créer une commande</h1>
<?php
$valeursProduits = isset($valeurs['produit_id']) && is_array($valeurs['produit_id']) ? $valeurs['produit_id'] : [];
$valeursQuantites = isset($valeurs['quantite']) && is_array($valeurs['quantite']) ? $valeurs['quantite'] : [];
$valeurClient = isset($valeurs['client_id']) && is_scalar($valeurs['client_id']) ? (string) $valeurs['client_id'] : '';
foreach ($valeursProduits as $index => $valeur) {
	if (!is_scalar($valeur)) {
		$valeursProduits[$index] = '';
	}
}
foreach ($valeursQuantites as $index => $valeur) {
	if (!is_scalar($valeur)) {
		$valeursQuantites[$index] = '';
	}
}
?>
<?php if ($erreurs !== []): ?>
	<div role="alert"><ul><?php foreach ($erreurs as $erreur): ?><li><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<?php if (!$estGestionnaire && $clientAssocie === false): ?>
	<p role="alert">Aucun profil client n’est associé à votre compte.</p>
<?php elseif ($produits === []): ?>
	<p role="alert">Aucun produit n’est disponible pour une commande.</p>
<?php else: ?>
	<form method="post" action="/commandes">
		<input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
		<?php if ($estGestionnaire): ?>
			<label for="client_id">Client</label>
			<select id="client_id" name="client_id" required>
				<option value="">Choisir un client</option>
				<?php foreach ($clients as $client): ?>
				<option value="<?= (int) $client['id'] ?>" <?= $valeurClient === (string) $client['id'] ? 'selected' : '' ?>><?= htmlspecialchars($client['prenom'] . ' ' . $client['nom_famille'], ENT_QUOTES, 'UTF-8') ?></option>
				<?php endforeach; ?>
			</select>
		<?php endif; ?>
		<?php for ($i = 0; $i < 4; $i++): ?>
			<fieldset>
				<legend>Produit <?= $i + 1 ?></legend>
				<label for="produit_<?= $i ?>">Produit</label>
				<select id="produit_<?= $i ?>" name="produit_id[]" <?= $i === 0 ? 'required' : '' ?>>
					<option value="">Choisir un produit</option>
					<?php foreach ($produits as $produit): ?>
						<option value="<?= (int) $produit['id'] ?>" <?= (string) ($valeursProduits[$i] ?? '') === (string) $produit['id'] ? 'selected' : '' ?>><?= htmlspecialchars($produit['nom'] . ' — ' . number_format((int) $produit['prix_vente'], 0, ',', ' ') . ' Ar', ENT_QUOTES, 'UTF-8') ?></option>
					<?php endforeach; ?>
				</select>
				<label for="quantite_<?= $i ?>">Quantité</label>
				<input id="quantite_<?= $i ?>" type="number" name="quantite[]" min="1" value="<?= htmlspecialchars((string) ($valeursQuantites[$i] ?? ($i === 0 ? '1' : '')), ENT_QUOTES, 'UTF-8') ?>" <?= $i === 0 ? 'required' : '' ?>>
			</fieldset>
		<?php endfor; ?>
		<button type="submit">Créer la commande</button>
	</form>
<?php endif; ?>
