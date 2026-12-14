<?php
namespace app\controllers;

use app\models\UtilisateurModel;
use app\utils\Csrf;
use app\utils\Redirection;
use app\utils\JournalAudit;
use Flight;
use PDOException;

class AuthController
{
	private const HASH_FACTICE = '$2y$10$GX1McLBYh/1RentnMCFW/uwORgH4dpsS01RlwkzsQovCpfSX6tHqC';
	public const MDP_MIN = 8;
	public const MDP_MAX = 72;

	private UtilisateurModel $utilisateurModel;

	public function __construct()
	{
		$this->utilisateurModel = new UtilisateurModel(Flight::db());
	}

	public function showRegister(): void
	{
		if (isset($_SESSION['utilisateur'])) {
			Flight::redirect('/', 302);
			return;
		}

		$this->afficher('auth/inscription', [
			'titre' => 'Inscription',
			'ancien' => ['prenom' => '', 'nom_famille' => '', 'email' => ''],
			'erreurs' => [],
			'csrf' => Csrf::token(),
		]);
	}

	public function logout(): void
	{
		if (!Csrf::verifier($this->champ('csrf'))) {
			$_SESSION['flash'] = 'Action refusée.';
			Flight::redirect('/', 302);
			return;
		}

		$_SESSION = [];
		$parametresCookie = session_get_cookie_params();
		if (ini_get('session.use_cookies')) {
			setcookie(session_name(), '', [
				'expires' => time() - 42000,
				'path' => $parametresCookie['path'],
				'domain' => $parametresCookie['domain'],
				'secure' => $parametresCookie['secure'],
				'httponly' => $parametresCookie['httponly'],
				'samesite' => $parametresCookie['samesite'] ?? 'Lax',
			]);
		}
		session_destroy();
		session_start();
		$_SESSION['flash'] = 'Vous êtes déconnecté.';
		Flight::redirect('/connexion', 302);
	}

	public function showLogin(): void
	{
		if (isset($_SESSION['utilisateur'])) {
			Flight::redirect('/');
			return;
		}

		$this->afficher('auth/connexion', [
			'titre' => 'Connexion',
			'ancien' => ['email' => ''],
			'erreurs' => [],
			'csrf' => Csrf::token(),
		]);
	}

	public function login(): void
	{
		if (isset($_SESSION['utilisateur'])) {
			Flight::redirect('/');
			return;
		}

		$ancien = ['email' => mb_strtolower(trim($this->champ('email')), 'UTF-8')];
		$motDePasse = $this->champ('mot_de_passe');
		$erreurs = [];

		if (!Csrf::verifier($this->champ('csrf'))) {
			$erreurs['csrf'] = 'Session expirée. Veuillez réessayer.';
		} elseif ($ancien['email'] === '' || $motDePasse === '') {
			$erreurs['identifiants'] = 'E-mail ou mot de passe incorrect.';
		} else {
			$utilisateur = $this->utilisateurModel->trouverParEmail($ancien['email']);
			$hash = $utilisateur === false ? self::HASH_FACTICE : $utilisateur['mot_de_passe_hash'];
			$motDePasseValide = password_verify($motDePasse, $hash);

			if ($utilisateur === false || !$motDePasseValide) {
				JournalAudit::enregistrer('CONNEXION_ECHOUEE', 'Authentification', null, $utilisateur === false ? null : (int) $utilisateur['id'], ['email_hash' => hash('sha256', $ancien['email'])]);
				$erreurs['identifiants'] = 'E-mail ou mot de passe incorrect.';
			} elseif (empty($utilisateur['email_verified_at'])) {
                JournalAudit::enregistrer('CONNEXION_REFUSEE_EMAIL_NON_VERIFIE', 'Authentification', (int)$utilisateur['id'], (int)$utilisateur['id']);
				$erreurs['identifiants'] = 'Votre adresse e-mail n’est pas encore vérifiée. Utilisez le lien de renvoi de vérification.';
			} else {
                JournalAudit::enregistrer('CONNEXION_REUSSIE', 'Authentification', (int) $utilisateur['id'], (int) $utilisateur['id']);
				session_regenerate_id(true);
				$_SESSION['utilisateur'] = [
					'id' => (int) $utilisateur['id'],
					'nom' => $utilisateur['nom'],
					'email' => $utilisateur['email'],
					'role' => $utilisateur['role'],
				];

				if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
					$this->utilisateurModel->mettreAJourHash(
						(int) $utilisateur['id'],
						password_hash($motDePasse, PASSWORD_DEFAULT)
					);
				}

				$_SESSION['flash'] = 'Bienvenue, ' . $utilisateur['nom'] . '.';
				$urlRetour = $_SESSION['url_retour'] ?? null;
				unset($_SESSION['url_retour']);
				if (is_string($urlRetour) && Redirection::estInterne($urlRetour)) {
					Flight::redirect($urlRetour, 302);
					return;
				}

				$urlAccueil = in_array($utilisateur['role'], ['gestionnaire', 'administrateur'], true)
					? '/tableau-de-bord'
					: '/products';
				Flight::redirect($urlAccueil, 302);
				return;
			}
		}

		$this->afficher('auth/connexion', [
			'titre' => 'Connexion',
			'ancien' => $ancien,
			'erreurs' => $erreurs,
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
			$nouvelId = $this->utilisateurModel->inscrireClient(
				$ancien['prenom'],
				$ancien['nom_famille'],
				$ancien['email'],
				$hash
			);
            (new SecuriteCompteController())->envoyerVerification($nouvelId, $ancien['email']);
            JournalAudit::enregistrer('INSCRIPTION', 'Utilisateur', $nouvelId, $nouvelId);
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

		$_SESSION['flash'] = 'Votre inscription est enregistrée. Vérifiez votre adresse e-mail avant de vous connecter.';
		Flight::redirect('/connexion', 302);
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
