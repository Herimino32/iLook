<?php
$erreurProfil = static function (string $champ) use ($erreursProfil): string {
	return isset($erreursProfil[$champ]) && is_string($erreursProfil[$champ])
		? $erreursProfil[$champ]
		: '';
};
$erreurMotDePasse = static function (string $champ) use ($erreursMotDePasse): string {
	return isset($erreursMotDePasse[$champ]) && is_string($erreursMotDePasse[$champ])
		? $erreursMotDePasse[$champ]
		: '';
};
?>
<h1>Mon profil</h1>
<?php if (!empty($utilisateur['pending_email'])): ?><p role="status">Nouvelle adresse en attente de confirmation : <?= htmlspecialchars($utilisateur['pending_email'],ENT_QUOTES,'UTF-8') ?>. L'ancienne adresse reste active jusqu'à la vérification.</p><?php endif; ?>
<p>Rôle : <strong><?= htmlspecialchars((string) $utilisateur['role'], ENT_QUOTES, 'UTF-8') ?></strong></p>

<?php if ($erreurProfil('general') !== ''): ?>
	<p role="alert"><?= htmlspecialchars($erreurProfil('general'), ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>
<section aria-labelledby="titre-informations">
	<h2 id="titre-informations">Informations personnelles</h2>
	<form method="post" action="/profil">
		<input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
		<div>
			<label for="nom">Nom complet</label>
			<input id="nom" name="nom" type="text" autocomplete="name" maxlength="201" required value="<?= htmlspecialchars((string) $ancien['nom'], ENT_QUOTES, 'UTF-8') ?>" <?= $erreurProfil('nom') !== '' ? 'aria-invalid="true" aria-describedby="erreur-profil-nom"' : '' ?>>
			<?php if ($erreurProfil('nom') !== ''): ?><p id="erreur-profil-nom" role="alert"><?= htmlspecialchars($erreurProfil('nom'), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
		</div>
		<div>
			<label for="email">E-mail</label>
			<input id="email" name="email" type="email" autocomplete="email" maxlength="150" required value="<?= htmlspecialchars((string) $ancien['email'], ENT_QUOTES, 'UTF-8') ?>" <?= $erreurProfil('email') !== '' ? 'aria-invalid="true" aria-describedby="erreur-profil-email"' : '' ?>>
			<?php if ($erreurProfil('email') !== ''): ?><p id="erreur-profil-email" role="alert"><?= htmlspecialchars($erreurProfil('email'), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
		</div>
		<div>
			<label for="profil-mot-de-passe-actuel">Mot de passe actuel</label>
			<input id="profil-mot-de-passe-actuel" name="mot_de_passe_actuel" type="password" autocomplete="current-password" <?= $erreurProfil('mot_de_passe_actuel') !== '' ? 'aria-invalid="true" aria-describedby="erreur-profil-mot-de-passe"' : '' ?>>
			<p>Requis seulement si vous changez d’e-mail.</p>
			<?php if ($erreurProfil('mot_de_passe_actuel') !== ''): ?><p id="erreur-profil-mot-de-passe" role="alert"><?= htmlspecialchars($erreurProfil('mot_de_passe_actuel'), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
		</div>
		<button type="submit">Enregistrer les informations</button>
	</form>
</section>

<?php if ($erreurMotDePasse('general') !== ''): ?>
	<p role="alert"><?= htmlspecialchars($erreurMotDePasse('general'), ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>
<section aria-labelledby="titre-mot-de-passe">
	<h2 id="titre-mot-de-passe">Changer le mot de passe</h2>
	<form method="post" action="/profil/mot-de-passe">
		<input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
		<div>
			<label for="mot-de-passe-actuel">Mot de passe actuel</label>
			<input id="mot-de-passe-actuel" name="mot_de_passe_actuel" type="password" autocomplete="current-password" required <?= $erreurMotDePasse('mot_de_passe_actuel') !== '' ? 'aria-invalid="true" aria-describedby="erreur-actuel"' : '' ?>>
			<?php if ($erreurMotDePasse('mot_de_passe_actuel') !== ''): ?><p id="erreur-actuel" role="alert"><?= htmlspecialchars($erreurMotDePasse('mot_de_passe_actuel'), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
		</div>
		<div>
			<label for="nouveau">Nouveau mot de passe</label>
			<input id="nouveau" name="nouveau" type="password" autocomplete="new-password" required <?= $erreurMotDePasse('nouveau') !== '' ? 'aria-invalid="true" aria-describedby="erreur-nouveau"' : '' ?>>
			<?php if ($erreurMotDePasse('nouveau') !== ''): ?><p id="erreur-nouveau" role="alert"><?= htmlspecialchars($erreurMotDePasse('nouveau'), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
		</div>
		<div>
			<label for="confirmation">Confirmer le nouveau mot de passe</label>
			<input id="confirmation" name="confirmation" type="password" autocomplete="new-password" required <?= $erreurMotDePasse('confirmation') !== '' ? 'aria-invalid="true" aria-describedby="erreur-confirmation"' : '' ?>>
			<?php if ($erreurMotDePasse('confirmation') !== ''): ?><p id="erreur-confirmation" role="alert"><?= htmlspecialchars($erreurMotDePasse('confirmation'), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
		</div>
		<button type="submit">Modifier le mot de passe</button>
	</form>
</section>
