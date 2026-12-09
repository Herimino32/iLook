<h1>Commande <?= htmlspecialchars((string) $commande['numero'], ENT_QUOTES, 'UTF-8') ?></h1>
<?php if ($erreurs !== []): ?><div role="alert"><ul><?php foreach ($erreurs as $erreur): ?><li><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<p>Client : <?= htmlspecialchars($commande['prenom'] . ' ' . $commande['nom_famille'], ENT_QUOTES, 'UTF-8') ?></p>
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
<?php if ($estProprietaire && $commande['statut'] === 'en_attente'): ?>
	<form method="post" action="/commandes/<?= (int) $commande['id'] ?>/lignes">
		<input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
		<h2>Remplacer les lignes</h2>
		<?php for ($i = 0; $i < 4; $i++): ?>
			<label for="modifier_produit_<?= $i ?>">Produit <?= $i + 1 ?></label>
			<select id="modifier_produit_<?= $i ?>" name="produit_id[]"><option value="">Choisir un produit</option><?php foreach ($produits as $produit): ?><option value="<?= (int) $produit['id'] ?>"><?= htmlspecialchars($produit['nom'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select>
			<label for="modifier_quantite_<?= $i ?>">Quantité</label>
			<input id="modifier_quantite_<?= $i ?>" type="number" min="1" name="quantite[]">
		<?php endfor; ?>
		<button type="submit">Enregistrer les lignes</button>
	</form>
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
