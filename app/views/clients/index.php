<?php use app\helpers\SearchHelper; ?>

<h1>Liste des clients</h1>

<?php if (empty($clients)): 

    ?>

    <p>Aucun client enregistré.</p>

<?php else: ?>

    <table>
       
<thead>
    <tr>
        <th>ID</th>

        <th>
            <?php
            $libelle = 'Prénom';
            $cleTri = 'prenom';
            $urlBase = '/clients';

            require __DIR__ . '/../components/sortable-column.php';
            ?>
        </th>

        <th>
            <?php
            $libelle = 'Nom';
            $cleTri = 'nom';
            $urlBase = '/clients';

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
                    <a href="/clients/<?= (int) $client['id'] ?>">
    Détail
</a>

<a href="/clients/<?= (int) $client['id'] ?>/edit">
    Modifier
</a>

<form
    action="/clients/<?= (int) $client['id'] ?>/delete"
    method="POST"
    style="display:inline;"
    onsubmit="return confirm('Voulez-vous vraiment supprimer ce client ?');"
>
    <button type="submit">Supprimer</button>
</form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

<?php if ($totalPages > 0): ?>

    <div class="pagination">

        <?php if ($page > 1): ?>
            <a href="<?= htmlspecialchars(
                SearchHelper::buildUrl($urlPagination, ['page' => $page - 1])
            ) ?>">
                &laquo; Précédent
            </a>
        <?php endif; ?>

        <?php for ($i = 1; $i <= $totalPages; $i++): ?>

            <?php if ($i === $page): ?>
                <strong><?= $i ?></strong>
            <?php else: ?>
                <a href="<?= htmlspecialchars(
                    SearchHelper::buildUrl($urlPagination, ['page' => $i])
                ) ?>">
                    <?= $i ?>
                </a>
            <?php endif; ?>

        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
            <a href="<?= htmlspecialchars(
                SearchHelper::buildUrl($urlPagination, ['page' => $page + 1])
            ) ?>">
                Suivant &raquo;
            </a>
        <?php endif; ?>

    </div>

    <p>
        Page <?= $page ?> sur <?= $totalPages ?>
        — <?= $totalClients ?> client(s)
    </p>

<?php endif; ?>


<?php endif; ?>
