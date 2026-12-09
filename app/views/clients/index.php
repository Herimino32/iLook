<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Liste des clients</h1>
        <?php if (($_SESSION['utilisateur']['role'] ?? '') === 'gestionnaire'): ?>
            <a href="/clients/create" class="btn btn-primary">Ajouter un client</a>
        <?php endif; ?>
    </div>

    <?php
    $urlBase = $configuration['url'];
    $placeholder = $configuration['placeholder'];
    require __DIR__ . '/../components/search.php';
    ?>

    <?php require __DIR__ . '/../components/filter.php'; ?>

    <?php if (empty($clients)): ?>
        <div class="alert alert-info">Aucun client enregistré.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>
                            <?php
                            $libelle = 'Prénom';
                            $cleTri = 'prenom';
                            require __DIR__ . '/../components/sortable-column.php';
                            ?>
                        </th>
                        <th>
                            <?php
                            $libelle = 'Nom';
                            $cleTri = 'nom';
                            require __DIR__ . '/../components/sortable-column.php';
                            ?>
                        </th>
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
                                <a href="/clients/<?= (int) $client['id'] ?>" class="btn btn-sm btn-outline-primary">
                                    Détail
                                </a>
                                <a href="/clients/<?= (int) $client['id'] ?>/edit" class="btn btn-sm btn-outline-secondary">
                                    Modifier
                                </a>
                                <?php
                                $action = '/clients/' . (int) $client['id'] . '/delete';
                                $message = 'Voulez-vous vraiment supprimer ce client ?';
                                require __DIR__ . '/../components/delete_form.php';
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php require __DIR__ . '/../components/pagination.php'; ?>

        <p class="text-center">
            Page <?= (int) $page ?> sur <?= (int) $totalPages ?>
            — <?= (int) $totalClients ?> client(s)
        </p>
    <?php endif; ?>
</div>
