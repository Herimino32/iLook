
<h1>Détail du client</h1>

<div>
    <p>
        <strong>ID :</strong>
        <?= htmlspecialchars((string) $client['id']) ?>
    </p>

    <p>
        <strong>Prénom :</strong>
        <?= htmlspecialchars($client['prenom']) ?>
    </p>

    <p>
        <strong>Nom :</strong>
        <?= htmlspecialchars($client['nom_famille']) ?>
    </p>

    <p>
        <strong>Téléphone :</strong>
        <?= htmlspecialchars($client['telephone'] ?? 'Non renseigné') ?>
    </p>

    <p>
        <strong>Email :</strong>
        <?= htmlspecialchars($client['email'] ?? 'Non renseigné') ?>
    </p>

    <p>
        <strong>Adresse :</strong>
        <?= htmlspecialchars($client['adresse'] ?? 'Non renseignée') ?>
    </p>

    <p>
        <strong>Date de naissance :</strong>
        <?= htmlspecialchars($client['date_naissance'] ?? 'Non renseignée') ?>
    </p>

    <p>
        <strong>Date de création :</strong>
        <?= htmlspecialchars($client['date_creation']) ?>
    </p>
</div>

<a href="/clients">Retour à la liste</a>
