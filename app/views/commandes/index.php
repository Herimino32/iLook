<h1><?= $estClient ? 'Mes commandes' : 'Commandes' ?></h1>

<?php if ($estClient): ?>
	<section aria-labelledby="titre-panier">
		<h2 id="titre-panier">Mon panier</h2>
		<?php if ($panier === []): ?>
			<p>Votre panier est vide. <a href="/products">Parcourir le catalogue</a></p>
		<?php else: ?>
			<form method="post" action="/commandes/panier/modifier">
				<input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
				<div class="table-responsive">
					<table>
						<thead><tr><th>Produit</th><th>Prix unitaire</th><th>Quantité</th><th>Sous-total</th></tr></thead>
						<tbody>
						<?php foreach ($panier as $ligne): ?>
							<tr>
								<td><?= htmlspecialchars($ligne['nom'], ENT_QUOTES, 'UTF-8') ?></td>
								<td><?= number_format((int) $ligne['prix_vente'], 0, ',', ' ') ?> Ar</td>
								<td><label class="visuellement-cache" for="panier-<?= (int) $ligne['id'] ?>">Quantité de <?= htmlspecialchars($ligne['nom'], ENT_QUOTES, 'UTF-8') ?></label><input id="panier-<?= (int) $ligne['id'] ?>" type="number" min="0" max="<?= (int) $ligne['stock'] ?>" name="quantite[<?= (int) $ligne['id'] ?>]" value="<?= (int) $ligne['quantite'] ?>"><small>Stock : <?= (int) $ligne['stock'] ?> — mettre 0 pour retirer</small></td>
								<td><?= number_format((int) $ligne['sous_total'], 0, ',', ' ') ?> Ar</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<p class="total-panier">Total estimé : <?= number_format((int) $totalPanier, 0, ',', ' ') ?> Ar</p>
				<p>Les prix sont relus depuis le catalogue lors de la création de la commande.</p>
				<button type="submit">Mettre à jour les quantités</button>
			</form>
			<form method="post" action="/commandes/panier/valider">
				<input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
				<button type="submit">Confirmer ma commande</button>
			</form>
		<?php endif; ?>
	</section>
<?php elseif ($peutCreer): ?>
	<p><a href="/commandes/create">Créer une commande directe (comptoir, sans devis)</a></p>
<?php endif; ?>

<section aria-labelledby="titre-commandes-existantes">
	<h2 id="titre-commandes-existantes"><?= $estClient ? 'Historique de mes commandes' : 'Liste des commandes' ?></h2>
	<?php if ($commandes === []): ?>
		<p>Aucune commande à afficher.</p>
	<?php else: ?>
		<div class="table-responsive">
			<table>
				<thead><tr><th>Numéro</th><?php if (!$estClient): ?><th>Client</th><?php endif; ?><th>Statut</th><th>Total</th><th>Date</th><th></th></tr></thead>
				<tbody>
				<?php foreach ($commandes as $commande): ?>
					<tr>
						<td><?= htmlspecialchars((string) $commande['numero'], ENT_QUOTES, 'UTF-8') ?></td>
						<?php if (!$estClient): ?><td><?= htmlspecialchars($commande['prenom'] . ' ' . $commande['nom_famille'], ENT_QUOTES, 'UTF-8') ?></td><?php endif; ?>
						<td><?= htmlspecialchars((string) $commande['statut'], ENT_QUOTES, 'UTF-8') ?></td>
						<td><?= number_format((int) $commande['total'], 0, ',', ' ') ?> Ar</td>
						<td><?= htmlspecialchars((string) $commande['date_creation'], ENT_QUOTES, 'UTF-8') ?></td>
						<td><a href="/commandes/<?= (int) $commande['id'] ?>">Détail</a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>
