<div class="container mt-4">
    <?php
    $role = $_SESSION['utilisateur']['role'] ?? '';
    $estGestionnaire = $role === 'gestionnaire';
    $estAdministrateur = $role === 'administrateur';
    $afficherSupprimes = $afficherSupprimes ?? false;
    ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><?= $afficherSupprimes ? 'Clients supprimés' : 'Liste des clients' ?></h1>
        <?php if ($estGestionnaire && !$afficherSupprimes): ?>
            <a href="/clients/create" class="btn btn-primary">Ajouter un client</a>
        <?php endif; ?>
    </div>
    <?php if ($estAdministrateur): ?>
        <p><a href="<?= $afficherSupprimes ? '/clients' : '/clients/supprimes' ?>"><?= $afficherSupprimes ? 'Retour aux clients actifs' : 'Voir les clients supprimés' ?></a></p>
    <?php endif; ?>
    <?php include __DIR__ . '/../components/form_submit_guard.php'; ?>

    <?php
    $urlBase = $configuration['url'];
    $placeholder = $configuration['placeholder'];
    require __DIR__ . '/../components/search.php';
    ?>

    <?php require __DIR__ . '/../components/filter.php'; ?>

    <?php if (empty($clients)): ?>
        <div class="alert alert-info"><?= $afficherSupprimes ? 'Aucun client supprimé.' : 'Aucun client enregistré.' ?></div>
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
                                <?php if (!$afficherSupprimes): ?>
                                    <a href="/clients/<?= (int) $client['id'] ?>" class="btn btn-sm btn-outline-primary">Détail</a>
                                    <?php if ($estGestionnaire): ?>
                                        <a href="/clients/<?= (int) $client['id'] ?>/edit" class="btn btn-sm btn-outline-secondary">Modifier</a>
                                        <?php
                                        $action = '/clients/' . (int) $client['id'] . '/delete';
                                        $message = 'Voulez-vous vraiment supprimer ce client ? Ses devis et commandes resteront conservés.';
                                        $libelle = 'Supprimer';
                                        require __DIR__ . '/../components/delete_form.php';
                                        ?>
                                    <?php endif; ?>
                                <?php elseif ($estAdministrateur): ?>
                                    <?php
                                    $action = '/clients/' . (int) $client['id'] . '/force-delete';
                                    $message = 'Supprimer définitivement ce client ? Cette action est irréversible.';
                                    $libelle = 'Supprimer définitivement';
                                    require __DIR__ . '/../components/delete_form.php';
                                    ?>
                                <?php endif; ?>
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
