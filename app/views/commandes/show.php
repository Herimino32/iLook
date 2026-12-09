<h1>Commande <?= htmlspecialchars((string) $commande['numero'], ENT_QUOTES, 'UTF-8') ?></h1>
<?php if ($erreurs !== []): ?><div role="alert"><ul><?php foreach ($erreurs as $erreur): ?><li><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<p>Client : <?= htmlspecialchars($commande['prenom'] . ' ' . $commande['nom_famille'], ENT_QUOTES, 'UTF-8') ?></p>
<?php if ($commande['devis_id'] !== null): ?><p>Issue du devis <a href="/devis/<?= (int) $commande['devis_id'] ?>">#<?= (int) $commande['devis_id'] ?></a></p><?php endif; ?>
<p>Statut : <?= htmlspecialchars((string) $commande['statut'], ENT_QUOTES, 'UTF-8') ?></p>
<p>Total : <?= number_format((int) $commande['total'], 0, ',', ' ') ?> Ar</p>
<table>
	<thead><tr><th>Produit</th><th>Quantité</th><th>Prix unitaire enregistré</th><th>Sous-total</th></tr></thead>
	<tbody><?php foreach ($commande['lignes'] as $ligne): ?>
		<tr>
			<td><?= htmlspecialchars($ligne['libelle'], ENT_QUOTES, 'UTF-8') ?></td>
			<td><?= (int) $ligne['quantite'] ?></td>
			<td><?= number_format((int) $ligne['prix_unitaire'], 0, ',', ' ') ?> Ar</td>
			<td><?= number_format((int) $ligne['quantite'] * (int) $ligne['prix_unitaire'], 0, ',', ' ') ?> Ar</td>
		</tr>
	<?php endforeach; ?></tbody>
</table>
<?php if ($estGestionnaire && $commande['statut'] === 'en_attente'): ?>
	<?php $nombreLignes = max(count($commande['lignes']), 1); ?>
	<form method="post" action="/commandes/<?= (int) $commande['id'] ?>/lignes">
		<input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
		<h2>Remplacer les lignes de la commande</h2>
		<table id="lignes-commande">
			<thead><tr><th>Produit</th><th>Quantité</th><th></th></tr></thead>
			<tbody>
			<?php for ($i = 0; $i < $nombreLignes; $i++): ?>
			<tr>
				<td><label for="modifier_produit_<?= $i ?>">Produit <?= $i + 1 ?></label><select id="modifier_produit_<?= $i ?>" name="produit_id[]" <?= $i === 0 ? 'required' : '' ?>><option value="">Choisir un produit</option><?php foreach ($produits as $produit): ?><option value="<?= (int) $produit['id'] ?>" <?= (string) $produit['id'] === (string) ($commande['lignes'][$i]['produit_id'] ?? '') ? 'selected' : '' ?>><?= htmlspecialchars($produit['nom'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></td>
				<td><label for="modifier_quantite_<?= $i ?>">Quantité</label><input id="modifier_quantite_<?= $i ?>" type="number" min="1" name="quantite[]" value="<?= htmlspecialchars((string) ($commande['lignes'][$i]['quantite'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" <?= $i === 0 ? 'required' : '' ?>></td>
				<td><button type="button" class="supprimer-ligne">Supprimer</button></td>
			</tr>
			<?php endfor; ?>
			</tbody>
		</table>
		<button type="button" id="ajouter-ligne">Ajouter une ligne</button>
		<button type="submit">Enregistrer les lignes</button>
	</form>
	<script nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce'), ENT_QUOTES, 'UTF-8') ?>">
		(function () {
			const tbody = document.querySelector('#lignes-commande tbody');
			function actualiserLignes() {
				Array.from(tbody.rows).forEach(function (ligne, index) {
					const select = ligne.querySelector('select');
					const quantite = ligne.querySelector('input');
					select.id = 'modifier_produit_' + index;
					select.labels[0].htmlFor = select.id;
					select.labels[0].textContent = 'Produit ' + (index + 1);
					quantite.id = 'modifier_quantite_' + index;
					quantite.labels[0].htmlFor = quantite.id;
				});
			}
			document.getElementById('ajouter-ligne').addEventListener('click', function () {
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
<?php if ($estGestionnaire && in_array($commande['statut'], ['en_attente', 'confirmee'], true)): ?>
	<form method="post" action="/commandes/<?= (int) $commande['id'] ?>/statut">
		<input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
		<label for="statut">Changer le statut</label>
		<select id="statut" name="statut">
			<?php if ($commande['statut'] === 'en_attente'): ?>
				<option value="confirmee">Confirmer</option>
			<?php else: ?>
				<option value="terminee">Terminer</option>
			<?php endif; ?>
			<option value="annulee">Annuler</option>
		</select>
		<button type="submit">Mettre à jour</button>
	</form>
<?php endif; ?>
<p><a href="/commandes">Retour aux commandes</a></p>
