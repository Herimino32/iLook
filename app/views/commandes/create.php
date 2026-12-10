<h1>Créer une commande</h1>
<?php
$valeursProduits = isset($valeurs['produit_id']) && is_array($valeurs['produit_id']) ? $valeurs['produit_id'] : [];
$valeursQuantites = isset($valeurs['quantite']) && is_array($valeurs['quantite']) ? $valeurs['quantite'] : [];
$valeurClient = isset($valeurs['client_id']) && is_scalar($valeurs['client_id']) ? (string) $valeurs['client_id'] : '';
$erreurPour = static function (string $champ) use ($erreurs): string {
	return isset($erreurs[$champ]) && is_string($erreurs[$champ]) ? $erreurs[$champ] : '';
};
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
$nombreLignes = max(count($valeursProduits), count($valeursQuantites), 1);
?>
<?php if ($erreurs !== []): ?>
	<div role="alert"><ul><?php foreach ($erreurs as $erreur): ?><li><?= htmlspecialchars((string) $erreur, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul></div>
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
			<select id="client_id" name="client_id" required <?= $erreurPour('client_id') !== '' ? 'aria-invalid="true" aria-describedby="erreur-client_id"' : '' ?>>
				<option value="">Choisir un client</option>
				<?php foreach ($clients as $client): ?>
				<option value="<?= (int) $client['id'] ?>" <?= $valeurClient === (string) $client['id'] ? 'selected' : '' ?>><?= htmlspecialchars($client['prenom'] . ' ' . $client['nom_famille'], ENT_QUOTES, 'UTF-8') ?></option>
				<?php endforeach; ?>
			</select>
			<?php if ($erreurPour('client_id') !== ''): ?><p id="erreur-client_id" role="alert"><?= htmlspecialchars($erreurPour('client_id'), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
		<?php endif; ?>
		<?php if ($erreurPour('lignes') !== ''): ?><p id="erreur-lignes" role="alert"><?= htmlspecialchars($erreurPour('lignes'), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
		<table id="lignes-commande">
			<thead><tr><th>Produit</th><th>Quantité</th><th></th></tr></thead>
			<tbody>
			<?php for ($i = 0; $i < $nombreLignes; $i++): ?>
				<tr>
					<td>
						<label for="produit_<?= $i ?>">Produit <?= $i + 1 ?></label>
						<select id="produit_<?= $i ?>" name="produit_id[]" <?= $i === 0 ? 'required' : '' ?> <?= $erreurPour('produit_id_' . $i) !== '' ? 'aria-invalid="true" aria-describedby="erreur-produit_' . $i . '"' : '' ?>>
							<option value="">Choisir un produit</option>
							<?php foreach ($produits as $produit): ?>
								<option value="<?= (int) $produit['id'] ?>" <?= (string) ($valeursProduits[$i] ?? '') === (string) $produit['id'] ? 'selected' : '' ?>><?= htmlspecialchars($produit['nom'] . ' — ' . number_format((int) $produit['prix_vente'], 0, ',', ' ') . ' Ar', ENT_QUOTES, 'UTF-8') ?></option>
							<?php endforeach; ?>
						</select>
						<?php if ($erreurPour('produit_id_' . $i) !== ''): ?><small id="erreur-produit_<?= $i ?>" role="alert"><?= htmlspecialchars($erreurPour('produit_id_' . $i), ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
					</td>
					<td>
						<label for="quantite_<?= $i ?>">Quantité</label>
						<input id="quantite_<?= $i ?>" type="number" name="quantite[]" min="1" value="<?= htmlspecialchars((string) ($valeursQuantites[$i] ?? ($i === 0 ? '1' : '')), ENT_QUOTES, 'UTF-8') ?>" <?= $i === 0 ? 'required' : '' ?> <?= $erreurPour('quantite_' . $i) !== '' ? 'aria-invalid="true" aria-describedby="erreur-quantite_' . $i . '"' : '' ?>>
						<?php if ($erreurPour('quantite_' . $i) !== ''): ?><small id="erreur-quantite_<?= $i ?>" role="alert"><?= htmlspecialchars($erreurPour('quantite_' . $i), ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
					</td>
					<td><button type="button" class="supprimer-ligne">Supprimer</button></td>
				</tr>
			<?php endfor; ?>
			</tbody>
		</table>
		<button type="button" id="ajouter-ligne">Ajouter une ligne</button>
		<button type="submit">Enregistrer la commande directe</button>
	</form>
	<script nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce'), ENT_QUOTES, 'UTF-8') ?>">
		(function () {
			const tbody = document.querySelector('#lignes-commande tbody');
			const ajouter = document.getElementById('ajouter-ligne');
			function actualiserLignes() {
				Array.from(tbody.rows).forEach(function (ligne, index) {
					const select = ligne.querySelector('select');
					const quantite = ligne.querySelector('input');
					select.id = 'produit_' + index;
					select.labels[0].htmlFor = select.id;
					select.labels[0].textContent = 'Produit ' + (index + 1);
					quantite.id = 'quantite_' + index;
					quantite.labels[0].htmlFor = quantite.id;
					quantite.labels[0].textContent = 'Quantité';
				});
			}
			ajouter.addEventListener('click', function () {
				const ligne = tbody.rows[0].cloneNode(true);
				ligne.querySelector('select').selectedIndex = 0;
				ligne.querySelector('input').value = '';
				ligne.querySelector('input').required = false;
				tbody.appendChild(ligne);
				actualiserLignes();
			});
			tbody.addEventListener('click', function (event) {
				if (event.target.classList.contains('supprimer-ligne') && tbody.rows.length > 1) {
					event.target.closest('tr').remove();
					actualiserLignes();
				}
			});
			actualiserLignes();
		}());
	</script>
<?php endif; ?>
