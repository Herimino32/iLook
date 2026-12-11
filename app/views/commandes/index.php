<h1>Commandes</h1>
<?php if ($peutCreer): ?>
	<p><a href="/commandes/create">Créer une commande directe (comptoir, sans devis)</a></p>
<?php else: ?>
	<p><a href="/devis/create">Demander un devis</a></p>
<?php endif; ?>
<?php if ($commandes === []): ?>
	<p>Aucune commande à afficher.</p>
<?php else: ?>
	<table>
		<thead><tr><th>Numéro</th><th>Client</th><th>Statut</th><th>Total</th><th>Date</th><th></th></tr></thead>
		<tbody>
		<?php foreach ($commandes as $commande): ?>
			<tr>
				<td><?= htmlspecialchars((string) $commande['numero'], ENT_QUOTES, 'UTF-8') ?></td>
				<td><?= htmlspecialchars($commande['prenom'] . ' ' . $commande['nom_famille'], ENT_QUOTES, 'UTF-8') ?></td>
				<td><?= htmlspecialchars((string) $commande['statut'], ENT_QUOTES, 'UTF-8') ?></td>
				<td><?= number_format((int) $commande['total'], 0, ',', ' ') ?> Ar</td>
				<td><?= htmlspecialchars((string) $commande['date_creation'], ENT_QUOTES, 'UTF-8') ?></td>
				<td><a href="/commandes/<?= (int) $commande['id'] ?>">Détail</a></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
<?php endif; ?>
