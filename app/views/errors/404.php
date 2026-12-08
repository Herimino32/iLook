
<?php
$titre = $titre ?? 'Ressource introuvable';
$message = $message ?? 'La ressource recherchée n’existe pas ou a été supprimée.';
$urlRetour = $urlRetour ?? '/';
$texteRetour = $texteRetour ?? 'Retour à l’accueil';
?>

<div class="error-page">

    <h1>404</h1>

    <h2><?= htmlspecialchars($titre, ENT_QUOTES, 'UTF-8') ?></h2>

    <p>
        <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
    </p>

    <a href="<?= htmlspecialchars($urlRetour, ENT_QUOTES, 'UTF-8') ?>">
        <?= htmlspecialchars($texteRetour, ENT_QUOTES, 'UTF-8') ?>
    </a>

</div>
