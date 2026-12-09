<h1>Devis</h1>
<?php if ($peutDemander): ?>
	<p><a href="/devis/create">Demander un devis</a></p>
<?php endif; ?>
<?php if ($devis === []): ?>
	<p>Aucun devis à afficher.</p>
<?php else: ?>
	<table>
		<thead><tr><th>Numéro</th><?php if ($estGestionnaire || !$peutDemander): ?><th>Client</th><?php endif; ?><th>Statut</th><th>Total</th><th>Validité</th><th></th></tr></thead>
		<tbody>
		<?php foreach ($devis as $item): ?>
			<tr>
				<td><?= htmlspecialchars((string) $item['numero'], ENT_QUOTES, 'UTF-8') ?></td>
				<?php if ($estGestionnaire || !$peutDemander): ?><td><?= htmlspecialchars($item['prenom'] . ' ' . $item['nom_famille'], ENT_QUOTES, 'UTF-8') ?></td><?php endif; ?>
				<td><?= htmlspecialchars((string) $item['statut'], ENT_QUOTES, 'UTF-8') ?></td>
				<td><?= number_format((int) $item['total'], 0, ',', ' ') ?> Ar</td>
				<td><?= htmlspecialchars((string) ($item['date_validite'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
				<td><a href="/devis/<?= (int) $item['id'] ?>">Détail</a></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
<?php endif; ?>
