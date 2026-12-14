#!/usr/bin/env php
<?php
require dirname(__DIR__, 2) . '/app/models/UtilisateurModel.php';

use app\models\UtilisateurModel;

$racine = dirname(__DIR__, 2);
$temporaire = sys_get_temp_dir() . '/ilook-profil-' . bin2hex(random_bytes(5));
$echecs = 0;
$db = null;

function verifier(string $nom, bool $ok, string $preuve = ''): void
{
	global $echecs;
	echo ($ok ? 'PASS' : 'FAIL') . ' — ' . $nom . ($preuve === '' ? '' : ' — ' . $preuve) . PHP_EOL;
	if (!$ok) {
		$echecs++;
	}
}

try {
	if (!mkdir($temporaire, 0700, true)) {
		throw new RuntimeException('Impossible de créer le dossier temporaire.');
	}
	foreach (['migrate.php', 'schema.sql', 'seed.sql'] as $fichier) {
		if (!copy($racine . '/app/database/' . $fichier, $temporaire . '/' . $fichier)) {
			throw new RuntimeException('Impossible de copier les fichiers de migration temporaires.');
		}
	}
	$descripteurs = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
	$processus = proc_open([PHP_BINARY, $temporaire . '/migrate.php', '--fresh', '--seed'], $descripteurs, $pipes, $racine);
	if (!is_resource($processus)) {
		throw new RuntimeException('Impossible de lancer la migration temporaire.');
	}
	$sortie = stream_get_contents($pipes[1]);
	$erreur = stream_get_contents($pipes[2]);
	fclose($pipes[1]);
	fclose($pipes[2]);
	$codeMigration = proc_close($processus);
	verifier('migration et seed sur base temporaire', $codeMigration === 0 && str_contains($sortie, 'Schéma et migrations appliqués.') && str_contains($sortie, 'Données de démonstration ajoutées.'), trim($sortie . $erreur));
	if ($codeMigration !== 0) {
		throw new RuntimeException('La migration temporaire a échoué.');
	}

	$db = new PDO('sqlite:' . $temporaire . '/ilook.sqlite');
	$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
	$model = new UtilisateurModel($db);
	verifier('e-mail d’un autre compte trouvé malgré les majuscules', $model->emailPrisParAutre('JEAN@ILOOK.TEST', 1));
	verifier('propre e-mail exclu malgré une casse différente', !$model->emailPrisParAutre('SARAH@ILOOK.TEST', 1));

	$comptes = [
		[1, 'Sarah profil test', 'sarah-profil-test@ilook.test', 'client'],
		[2, 'Jean profil test', 'jean-profil-test@ilook.test', 'gestionnaire'],
		[3, 'Admin profil test', 'admin-profil-test@ilook.test', 'administrateur'],
	];
	foreach ($comptes as [$id, $nom, $email, $roleAttendu]) {
		$model->mettreAJourProfil($id, $nom, $email);
		$compte = $model->trouverParId($id);
		verifier('mise à jour du profil ' . $id . ' sans changement de rôle',
			$compte['nom'] === $nom && $compte['email'] === $email && $compte['role'] === $roleAttendu
		);
	}

	$collision = false;
	try {
		$model->mettreAJourProfil(3, 'Collision test', 'SARAH-PROFIL-TEST@ILOOK.TEST');
	} catch (PDOException $erreur) {
		$collision = $erreur->getCode() === '23000';
	}
	verifier('collision d’e-mail insensible à la casse : PDOException 23000', $collision);

	$hashInitial = (string) $model->trouverParEmail('sarah-profil-test@ilook.test')['mot_de_passe_hash'];
	$ancienValide = password_verify('Demo123!', $hashInitial);
	$motDePasseIncorrect = password_verify('FauxMotDePasse!', $hashInitial);
	verifier('ancien mot de passe reconnu et ancien faux refusé avant changement', $ancienValide && !$motDePasseIncorrect);
	$nouveauMotDePasse = 'ProfilSecurise2026!';
	$hashNouveau = password_hash($nouveauMotDePasse, PASSWORD_DEFAULT);
	$model->mettreAJourHash(1, $hashNouveau);
	$hashApres = (string) $model->trouverParEmail('sarah-profil-test@ilook.test')['mot_de_passe_hash'];
	verifier('hash bcrypt enregistré, ancien refusé et nouveau accepté',
		str_starts_with($hashApres, '$2y$')
		&& !password_verify('Demo123!', $hashApres)
		&& password_verify($nouveauMotDePasse, $hashApres)
	);
	foreach ([1 => 'client', 2 => 'gestionnaire', 3 => 'administrateur'] as $id => $role) {
		verifier('rôle ' . $role . ' inchangé après toutes les méthodes du modèle', $model->trouverParId($id)['role'] === $role);
	}

	$source = file_get_contents($racine . '/app/models/UtilisateurModel.php');
	$corpsProfil = preg_match('/public function mettreAJourProfil\([^)]*\): void\s*\{(.*?)\n\t\}/s', $source, $match) ? $match[1] : '';
	verifier('méthode SQL du profil sans colonne role', $corpsProfil !== '' && stripos($corpsProfil, 'role') === false);
} catch (Throwable $erreur) {
	fwrite(STDERR, 'ERREUR — ' . $erreur->getMessage() . PHP_EOL);
	$echecs++;
} finally {
	$db = null;
	if (is_dir($temporaire)) {
		foreach (glob($temporaire . '/*') ?: [] as $fichier) {
			@unlink($fichier);
		}
		@rmdir($temporaire);
	}
}

echo 'Échecs : ' . $echecs . PHP_EOL;
exit($echecs === 0 ? 0 : 1);
