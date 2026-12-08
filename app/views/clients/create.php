
<h1>Ajouter un client</h1>

<?php if (!empty($erreurs)): ?>
    <div class="alert alert-danger">
        <strong>Veuillez corriger les erreurs :</strong>
        <ul>
            <?php foreach ($erreurs as $erreur): ?>
                <li><?= htmlspecialchars($erreur) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form action="/clients" method="POST" id="form-client">

    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

    <div>
        <label for="prenom">Prénom *</label>
        <input
            type="text"
            id="prenom"
            name="prenom"
            required
            maxlength="100"
            value="<?= htmlspecialchars($ancien['prenom'] ?? '') ?>"
        >
    </div>

    <div>
        <label for="nom_famille">Nom *</label>
        <input
            type="text"
            id="nom_famille"
            name="nom_famille"
            required
            maxlength="100"
            value="<?= htmlspecialchars($ancien['nom_famille'] ?? '') ?>"
        >
    </div>

    <div>
        <label for="telephone">Téléphone</label>
        <input
            type="tel"
            id="telephone"
            name="telephone"
            value="<?= htmlspecialchars($ancien['telephone'] ?? '') ?>"
        >
    </div>

    <div>
        <label for="email">Email</label>
        <input
            type="email"
            id="email"
            name="email"
            value="<?= htmlspecialchars($ancien['email'] ?? '') ?>"
        >
    </div>

    <small>Le téléphone ou l'email est obligatoire.</small>

    <div>
        <label for="adresse">Adresse</label>
        <textarea id="adresse" name="adresse"><?= htmlspecialchars($ancien['adresse'] ?? '') ?></textarea>
    </div>

    <div>
        <label for="date_naissance">Date de naissance</label>
        <input
            type="date"
            id="date_naissance"
            name="date_naissance"
            max="<?= date('Y-m-d') ?>"
            value="<?= htmlspecialchars($ancien['date_naissance'] ?? '') ?>"
        >
    </div>

    <div>
        <label for="notes">Notes</label>
        <textarea id="notes" name="notes"><?= htmlspecialchars($ancien['notes'] ?? '') ?></textarea>
    </div>


    <button type="submit">Enregistrer le client</button>

    <a href="/clients">Annuler</a>

</form>

<script nonce="<?= htmlspecialchars(Flight::get('csp_nonce'), ENT_QUOTES, 'UTF-8') ?>">
    const formulaire = document.getElementById('form-client');
    const telephone = document.getElementById('telephone');
    const email = document.getElementById('email');

    function verifierContact() {
        const contactManquant =
            telephone.value.trim() === '' &&
            email.value.trim() === '';

        telephone.setCustomValidity(
            contactManquant
                ? 'Renseignez un téléphone ou un email.'
                : ''
        );

        email.setCustomValidity(
            contactManquant
                ? 'Renseignez un téléphone ou un email.'
                : ''
        );
    }

    telephone.addEventListener('input', verifierContact);
    email.addEventListener('input', verifierContact);

    formulaire.addEventListener('submit', function(event) {
        verifierContact();

        if (!formulaire.checkValidity()) {
            event.preventDefault();
            formulaire.reportValidity();
        }
    });
</script>
