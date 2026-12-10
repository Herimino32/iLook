<h1>Devis <?= htmlspecialchars((string) $devis['numero'], ENT_QUOTES, 'UTF-8') ?></h1>
<?php
$erreurPour = static function (string $champ) use ($erreurs): string {
	return isset($erreurs[$champ]) && is_string($erreurs[$champ]) ? $erreurs[$champ] : '';
};
?>
<?php if ($erreurs !== []): ?><div role="alert"><ul><?php foreach ($erreurs as $erreur): ?><li><?= htmlspecialchars((string) $erreur, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<p>Client : <?= htmlspecialchars($devis['prenom'] . ' ' . $devis['nom_famille'], ENT_QUOTES, 'UTF-8') ?></p>
<p>Statut : <?= htmlspecialchars((string) $devis['statut'], ENT_QUOTES, 'UTF-8') ?></p>
<?php if (!empty($devis['note_demande'])): ?><p>Demande : <?= nl2br(htmlspecialchars((string) $devis['note_demande'], ENT_QUOTES, 'UTF-8')) ?></p><?php endif; ?>
<p>Date de validité : <?= htmlspecialchars((string) ($devis['date_validite'] ?? 'Non définie'), ENT_QUOTES, 'UTF-8') ?></p>
<table>
	<thead><tr><th>Produit / monture</th><th>Quantité</th><th>Prix unitaire</th><th>Sous-total</th></tr></thead>
	<tbody><?php foreach ($devis['lignes'] as $ligne): ?>
		<tr>
			<td><?= htmlspecialchars($ligne['libelle'], ENT_QUOTES, 'UTF-8') ?></td>
			<td><?= (int) $ligne['quantite'] ?></td>
			<td><?= number_format((int) $ligne['prix_unitaire'], 0, ',', ' ') ?> Ar</td>
			<td><?= number_format((int) $ligne['quantite'] * (int) $ligne['prix_unitaire'], 0, ',', ' ') ?> Ar</td>
		</tr>
	<?php endforeach; ?></tbody>
</table>
<?php if ((int) $devis['montant_remise'] > 0): ?><p>Remise : <?= number_format((int) $devis['montant_remise'], 0, ',', ' ') ?> Ar</p><?php endif; ?>
<p>Total : <?= number_format((int) $devis['total'], 0, ',', ' ') ?> Ar</p>

<?php if ($estGestionnaire && in_array($devis['statut'], ['en_attente', 'brouillon'], true)): ?>
	<?php
	$valeursProduits = isset($valeurs['produit_id']) && is_array($valeurs['produit_id'])
		? $valeurs['produit_id']
		: array_column($devis['lignes'], 'produit_id');
	$valeursQuantites = isset($valeurs['quantite']) && is_array($valeurs['quantite'])
		? $valeurs['quantite']
		: array_column($devis['lignes'], 'quantite');
	$nombreLignes = max(count($valeursProduits), count($valeursQuantites), 1);
	?>
	<form method="post" action="/devis/<?= (int) $devis['id'] ?>/preparer">
		<input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
		<h2>Préparer le devis</h2>
		<table id="lignes-devis">
			<thead><tr><th>Produit / monture</th><th>Quantité</th><th></th></tr></thead>
			<tbody>
			<?php for ($i = 0; $i < $nombreLignes; $i++): ?>
				<tr>
					<td>
						<label for="produit_<?= $i ?>">Produit <?= $i + 1 ?></label>
						<select id="produit_<?= $i ?>" name="produit_id[]" <?= $erreurPour('produit_id_' . $i) !== '' ? 'aria-invalid="true" aria-describedby="erreur-produit_' . $i . '"' : '' ?>>
							<option value="">Choisir un produit</option>
							<?php foreach ($produits as $produit): ?>
								<option value="<?= (int) $produit['id'] ?>" <?= (string) ($valeursProduits[$i] ?? '') === (string) $produit['id'] ? 'selected' : '' ?>><?= htmlspecialchars($produit['nom'] . ' — ' . number_format((int) $produit['prix_vente'], 0, ',', ' ') . ' Ar', ENT_QUOTES, 'UTF-8') ?></option>
							<?php endforeach; ?>
						</select>
						<?php if ($erreurPour('produit_id_' . $i) !== ''): ?><small id="erreur-produit_<?= $i ?>" role="alert"><?= htmlspecialchars($erreurPour('produit_id_' . $i), ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
					</td>
					<td>
						<label for="quantite_<?= $i ?>">Quantité</label>
						<input id="quantite_<?= $i ?>" type="number" name="quantite[]" min="1" value="<?= htmlspecialchars((string) ($valeursQuantites[$i] ?? ''), ENT_QUOTES, 'UTF-8') ?>" <?= $erreurPour('quantite_' . $i) !== '' ? 'aria-invalid="true" aria-describedby="erreur-quantite_' . $i . '"' : '' ?>>
						<?php if ($erreurPour('quantite_' . $i) !== ''): ?><small id="erreur-quantite_<?= $i ?>" role="alert"><?= htmlspecialchars($erreurPour('quantite_' . $i), ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
					</td>
					<td><button type="button" class="supprimer-ligne">Supprimer</button></td>
				</tr>
			<?php endfor; ?>
			</tbody>
		</table>
		<button type="button" id="ajouter-ligne">Ajouter une ligne</button>
		<?php if ($erreurPour('lignes') !== ''): ?><p role="alert"><?= htmlspecialchars($erreurPour('lignes'), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
		<label for="montant_remise">Remise (Ar)</label>
		<input id="montant_remise" type="number" name="montant_remise" min="0" value="<?= htmlspecialchars((string) ($valeurs['montant_remise'] ?? $devis['montant_remise']), ENT_QUOTES, 'UTF-8') ?>" <?= $erreurPour('montant_remise') !== '' ? 'aria-invalid="true" aria-describedby="erreur-montant_remise"' : '' ?>>
		<?php if ($erreurPour('montant_remise') !== ''): ?><small id="erreur-montant_remise" role="alert"><?= htmlspecialchars($erreurPour('montant_remise'), ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
		<label for="date_validite">Valide jusqu’au</label>
		<input id="date_validite" type="date" name="date_validite" min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars((string) ($valeurs['date_validite'] ?? $devis['date_validite'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" <?= $erreurPour('date_validite') !== '' ? 'aria-invalid="true" aria-describedby="erreur-date_validite"' : '' ?>>
		<?php if ($erreurPour('date_validite') !== ''): ?><small id="erreur-date_validite" role="alert"><?= htmlspecialchars($erreurPour('date_validite'), ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
		<?php if ($erreurPour('formulaire') !== ''): ?><p role="alert"><?= htmlspecialchars($erreurPour('formulaire'), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
		<?php if ($erreurPour('action_devis') !== ''): ?><p role="alert"><?= htmlspecialchars($erreurPour('action_devis'), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
		<button type="submit" name="action_devis" value="brouillon">Enregistrer le brouillon</button>
		<button type="submit" name="action_devis" value="envoye">Envoyer au client</button>
	</form>
	<script nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce'), ENT_QUOTES, 'UTF-8') ?>">
		(function () {
			const tbody = document.querySelector('#lignes-devis tbody');
			function actualiserLignes() {
				Array.from(tbody.rows).forEach(function (ligne, index) {
					const select = ligne.querySelector('select');
					const quantite = ligne.querySelector('input');
					select.id = 'produit_' + index;
					select.labels[0].htmlFor = select.id;
					select.labels[0].textContent = 'Produit ' + (index + 1);
					quantite.id = 'quantite_' + index;
					quantite.labels[0].htmlFor = quantite.id;
				});
			}
			document.getElementById('ajouter-ligne').addEventListener('click', function () {
				const ligne = tbody.rows[0].cloneNode(true);
				ligne.querySelector('select').selectedIndex = 0;
				ligne.querySelector('input').value = '';
				ligne.querySelector('select').required = false;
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
<?php elseif ($estClient && $devis['statut'] === 'envoye'): ?>
	<form method="post" action="/devis/<?= (int) $devis['id'] ?>/decision">
		<input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
		<?php if ($erreurPour('decision') !== ''): ?><p role="alert"><?= htmlspecialchars($erreurPour('decision'), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
		<button type="submit" name="decision" value="accepte">Accepter le devis et créer la commande</button>
		<button type="submit" name="decision" value="refuse">Refuser le devis</button>
	</form>
<?php endif; ?>
<?php if ($estClient && $devis['statut'] !== 'envoye' && $erreurPour('decision') !== ''): ?><p role="alert"><?= htmlspecialchars($erreurPour('decision'), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<p><a href="/devis">Retour aux devis</a></p>
