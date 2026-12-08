<?php
namespace app\controllers;

use app\models\UtilisateurModel;
use app\utils\Csrf;
use Flight;
use PDOException;

class AuthController
{
	private const MDP_MIN = 8;
	private const MDP_MAX = 72;

	private UtilisateurModel $utilisateurModel;

	public function __construct()
	{
		$this->utilisateurModel = new UtilisateurModel(Flight::db());
	}

	public function showRegister(): void
	{
		if (isset($_SESSION['utilisateur'])) {
			Flight::redirect('/');
			return;
		}

		$this->afficher('auth/inscription', [
			'titre' => 'Inscription',
			'ancien' => ['prenom' => '', 'nom_famille' => '', 'email' => ''],
			'erreurs' => [],
			'csrf' => Csrf::token(),
		]);
	}

	public function register(): void
	{
		if (isset($_SESSION['utilisateur'])) {
			Flight::redirect('/');
			return;
		}

		$ancien = [
			'prenom' => trim($this->champ('prenom')),
			'nom_famille' => trim($this->champ('nom_famille')),
			'email' => mb_strtolower(trim($this->champ('email')), 'UTF-8'),
		];
		$erreurs = [];

		if (!Csrf::verifier($this->champ('csrf'))) {
			$erreurs['csrf'] = 'Session expirée. Veuillez réessayer.';
		}

		foreach (['prenom' => 'prénom', 'nom_famille' => 'nom'] as $champ => $libelle) {
			if ($ancien[$champ] === '') {
				$erreurs[$champ] = 'Le ' . $libelle . ' est obligatoire.';
			} elseif (mb_strlen($ancien[$champ], 'UTF-8') > 100) {
				$erreurs[$champ] = 'Le ' . $libelle . ' ne peut pas dépasser 100 caractères.';
			}
		}

		if ($ancien['email'] === '') {
			$erreurs['email'] = "L'e-mail est obligatoire.";
		} elseif (mb_strlen($ancien['email'], 'UTF-8') > 150 || filter_var($ancien['email'], FILTER_VALIDATE_EMAIL) === false) {
			$erreurs['email'] = "L'adresse e-mail est invalide.";
		}

		$motDePasse = $this->champ('mot_de_passe');
		$confirmation = $this->champ('confirmation');
		$longueurMotDePasse = strlen($motDePasse);
		if ($longueurMotDePasse < self::MDP_MIN || $longueurMotDePasse > self::MDP_MAX) {
			$erreurs['mot_de_passe'] = 'Le mot de passe doit contenir entre 8 et 72 octets.';
		} elseif ($motDePasse !== $confirmation) {
			$erreurs['confirmation'] = 'La confirmation du mot de passe ne correspond pas.';
		}

		if (!isset($erreurs['email']) && $this->utilisateurModel->emailExiste($ancien['email'])) {
			$erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
		}

		if ($erreurs !== []) {
			$this->afficher('auth/inscription', [
				'titre' => 'Inscription',
				'ancien' => $ancien,
				'erreurs' => $erreurs,
				'csrf' => Csrf::token(),
			]);
			return;
		}

		try {
			$hash = password_hash($motDePasse, PASSWORD_DEFAULT);
			$this->utilisateurModel->inscrireClient(
				$ancien['prenom'],
				$ancien['nom_famille'],
				$ancien['email'],
				$hash
			);
		} catch (PDOException $erreur) {
			if ($erreur->getCode() !== '23000') {
				throw $erreur;
			}
			$this->afficher('auth/inscription', [
				'titre' => 'Inscription',
				'ancien' => $ancien,
				'erreurs' => ['email' => 'Cette adresse e-mail est déjà utilisée.'],
				'csrf' => Csrf::token(),
			]);
			return;
		}

		$_SESSION['flash'] = 'Votre inscription est enregistrée. Vous pourrez vous connecter prochainement.';
		// TODO : remplacer par /connexion.
		Flight::redirect('/inscription');
	}

	private function champ(string $nom): string
	{
		$valeur = $_POST[$nom] ?? '';
		return is_string($valeur) ? $valeur : '';
	}

	private function afficher(string $vue, array $donnees): void
	{
		$contenu = Flight::view()->fetch($vue, $donnees);
		Flight::render('layout', $donnees + ['contenu' => $contenu]);
	}
}
