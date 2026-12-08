
<h1>Liste des clients</h1>

<?php if (empty($clients)): ?>

    <p>Aucun client enregistré.</p>

<?php else: ?>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Prénom</th>
                <th>Nom</th>
                <th>Téléphone</th>
                <th>Email</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($clients as $client): ?>
                <tr>
                    <td><?= htmlspecialchars((string) $client['id']) ?></td>
                    <td><?= htmlspecialchars($client['prenom']) ?></td>
                    <td><?= htmlspecialchars($client['nom_famille']) ?></td>
                    <td><?= htmlspecialchars($client['telephone'] ?? '') ?></td>
                    <td><?= htmlspecialchars($client['email'] ?? '') ?></td>
                    <td>
                        <a href="/clients/<?= (int) $client['id'] ?>">
                            Voir le détail
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

<?php endif; ?>
