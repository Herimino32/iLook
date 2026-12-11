<?php
namespace app\controllers;

use app\models\UtilisateurModel;
use app\utils\Acces;
use app\utils\Csrf;
use app\utils\JournalAudit;
use Flight;
use PDOException;
use Throwable;
use Tracy\Debugger;

class ProfilController
{
	private UtilisateurModel $utilisateurModel;

	public function __construct()
	{
		$this->utilisateurModel = new UtilisateurModel(Flight::db());
	}

	public function show(): void
	{
		$utilisateur = $this->utilisateurCourant();
		if ($utilisateur === false) {
			return;
		}

		$this->afficher($utilisateur, [], [], [
			'nom' => $utilisateur['nom'],
			'email' => $utilisateur['email'],
		]);
	}

	public function update(): void
	{
		if (!$this->verifierCsrf()) {
			Acces::refuser();
			return;
		}

		$utilisateur = $this->utilisateurCourant();
		if ($utilisateur === false) {
			return;
		}

		$ancien = [
			'nom' => trim($this->champ('nom')),
			'email' => mb_strtolower(trim($this->champ('email')), 'UTF-8'),
		];
		$motDePasseActuel = $this->champ('mot_de_passe_actuel');
		$erreursProfil = [];

		if ($ancien['nom'] === '') {
			$erreursProfil['nom'] = 'Le nom est obligatoire.';
		} elseif (mb_strlen($ancien['nom'], 'UTF-8') > 201) {
			$erreursProfil['nom'] = 'Le nom ne peut pas dépasser 201 caractères.';
		}

		if ($ancien['email'] === '') {
			$erreursProfil['email'] = "L'e-mail est obligatoire.";
		} elseif (mb_strlen($ancien['email'], 'UTF-8') > 150 || filter_var($ancien['email'], FILTER_VALIDATE_EMAIL) === false) {
			$erreursProfil['email'] = "L'adresse e-mail est invalide.";
		}

		$emailChange = mb_strtolower((string) $utilisateur['email'], 'UTF-8') !== $ancien['email'];
		if (!isset($erreursProfil['email']) && $this->utilisateurModel->emailPrisParAutre($ancien['email'], (int) $utilisateur['id'])) {
			$erreursProfil['email'] = 'Cette adresse e-mail est déjà utilisée.';
		}

		if ($emailChange) {
			$compteAvecHash = $this->utilisateurModel->trouverParEmail((string) $utilisateur['email']);
			if ($motDePasseActuel === '' || $compteAvecHash === false || !password_verify($motDePasseActuel, (string) $compteAvecHash['mot_de_passe_hash'])) {
				$erreursProfil['mot_de_passe_actuel'] = 'Le mot de passe actuel est obligatoire et doit être correct pour changer l’e-mail.';
			}
		}

		if ($erreursProfil !== []) {
			$this->afficher($utilisateur, $erreursProfil, [], $ancien);
			return;
		}

		try {
            if ($emailChange) {
                $this->utilisateurModel->mettreAJourNom((int)$utilisateur['id'], $ancien['nom']);
                $securite = new \app\models\SecuriteCompte(Flight::db());
                $token = bin2hex(random_bytes(32));
                $securite->marquerEmailEnAttente((int)$utilisateur['id'], $ancien['email'], hash('sha256',$token));
                \app\utils\MailSimule::envoyerLien($ancien['email'], 'Confirmez votre nouvelle adresse e-mail', $this->baseUrl().'/verification/confirmer?token='.rawurlencode($token));
                $_SESSION['flash'] = 'Nom mis à jour. Confirmez la nouvelle adresse depuis le lien envoyé avant son remplacement.';
                JournalAudit::enregistrer('CHANGEMENT_EMAIL_DEMANDE','Utilisateur',(int)$utilisateur['id'],(int)$utilisateur['id']);
            } else {
                $this->utilisateurModel->mettreAJourProfil((int) $utilisateur['id'], $ancien['nom'], $ancien['email']);
                $_SESSION['flash'] = 'Profil mis à jour.';
            }
            $_SESSION['utilisateur']['nom'] = $ancien['nom'];
			Flight::redirect('/profil', 302);
		} catch (PDOException $erreur) {
			if ($erreur->getCode() === '23000') {
				$this->afficher($utilisateur, ['email' => 'Cette adresse e-mail est déjà utilisée.'], [], $ancien);
				return;
			}
			Debugger::log($erreur);
			$this->afficher($utilisateur, ['general' => 'Le profil n’a pas pu être mis à jour. Réessayez.'], [], $ancien);
		} catch (Throwable $erreur) {
			Debugger::log($erreur);
			$this->afficher($utilisateur, ['general' => 'Le profil n’a pas pu être mis à jour. Réessayez.'], [], $ancien);
		}
	}

	public function changerMotDePasse(): void
	{
		if (!$this->verifierCsrf()) {
			Acces::refuser();
			return;
		}

		$utilisateur = $this->utilisateurCourant();
		if ($utilisateur === false) {
			return;
		}

		$motDePasseActuel = $this->champ('mot_de_passe_actuel');
		$nouveau = $this->champ('nouveau');
		$confirmation = $this->champ('confirmation');
		$erreursMotDePasse = [];
		$compteAvecHash = $this->utilisateurModel->trouverParEmail((string) $utilisateur['email']);

		if ($motDePasseActuel === '' || $compteAvecHash === false || !password_verify($motDePasseActuel, (string) $compteAvecHash['mot_de_passe_hash'])) {
			$erreursMotDePasse['mot_de_passe_actuel'] = 'Mot de passe actuel incorrect.';
		}

		$longueur = strlen($nouveau);
		if ($longueur < AuthController::MDP_MIN || $longueur > AuthController::MDP_MAX) {
			$erreursMotDePasse['nouveau'] = 'Le mot de passe doit contenir entre 8 et 72 octets.';
		} elseif ($nouveau !== $confirmation) {
			$erreursMotDePasse['confirmation'] = 'La confirmation du mot de passe ne correspond pas.';
		} elseif ($nouveau === $motDePasseActuel) {
			$erreursMotDePasse['nouveau'] = 'Le nouveau mot de passe doit être différent de l’ancien.';
		}

		if ($erreursMotDePasse !== []) {
			$this->afficher($utilisateur, [], $erreursMotDePasse, [
				'nom' => $utilisateur['nom'],
				'email' => $utilisateur['email'],
			]);
			return;
		}

		try {
			$this->utilisateurModel->mettreAJourHash(
				(int) $utilisateur['id'],
				password_hash($nouveau, PASSWORD_DEFAULT)
			);
			session_regenerate_id(true);
			$_SESSION['flash'] = 'Mot de passe modifié.';
			Flight::redirect('/profil', 302);
		} catch (Throwable $erreur) {
			Debugger::log($erreur);
			$this->afficher($utilisateur, [], ['general' => 'Le mot de passe n’a pas pu être modifié. Réessayez.'], [
				'nom' => $utilisateur['nom'],
				'email' => $utilisateur['email'],
			]);
		}
	}

	private function utilisateurCourant(): array|false
	{
		$session = Acces::utilisateur();
		if ($session === null) {
			Acces::refuser();
			return false;
		}

		$utilisateur = $this->utilisateurModel->trouverParId((int) ($session['id'] ?? 0));
		if ($utilisateur === false) {
			Acces::refuser();
			return false;
		}
		return $utilisateur;
	}

	private function verifierCsrf(): bool
	{
		return Csrf::verifier($_POST['csrf'] ?? null);
	}

	private function champ(string $nom): string
	{
		$valeur = $_POST[$nom] ?? '';
		return is_string($valeur) ? $valeur : '';
	}

    private function baseUrl(): string
    {
        $host=(string)($_SERVER['HTTP_HOST']??'localhost:8000');
        if (!preg_match('/^[a-zA-Z0-9.:-]+$/',$host)) $host='localhost:8000';
        $scheme=(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off')?'https':'http';
        return $scheme.'://'.$host;
    }

	private function afficher(array $utilisateur, array $erreursProfil, array $erreursMotDePasse, array $ancien): void
	{
		$donnees = [
			'titre' => 'Mon profil',
			'utilisateur' => $utilisateur,
			'erreursProfil' => $erreursProfil,
			'erreursMotDePasse' => $erreursMotDePasse,
			'ancien' => $ancien + ['nom' => $utilisateur['nom'], 'email' => $utilisateur['email']],
			'csrf' => Csrf::token(),
		];
		$contenu = Flight::view()->fetch('profil/index', $donnees);
		Flight::render('layout', $donnees + ['contenu' => $contenu]);
	}
}
