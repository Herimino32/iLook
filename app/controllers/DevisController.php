<?php
namespace app\controllers;

use app\models\Devis;
use app\utils\Acces;
use app\utils\Csrf;
use Flight;
use PDOException;
use RuntimeException;
use Throwable;

class DevisController
{
	private Devis $devis;

	public function __construct()
	{
		$this->devis = new Devis(Flight::db());
	}

	public function index(): void
	{
		$utilisateur = Acces::utilisateur();
		$gestionnaire = ($utilisateur['role'] ?? '') === 'gestionnaire';
		$peutVoirTous = \in_array($utilisateur['role'] ?? '', ['gestionnaire', 'administrateur'], true);
		$this->afficher('devis/index', [
			'titre' => 'Devis',
			'devis' => $this->devis->lister($peutVoirTous ? null : (int) $utilisateur['id']),
			'estGestionnaire' => $gestionnaire,
			'peutDemander' => ($utilisateur['role'] ?? '') === 'client',
		]);
	}

	public function create(): void
	{
		$this->afficher('devis/create', [
			'titre' => 'Demander un devis',
			'erreurs' => [],
			'csrf' => Csrf::token(),
			'note' => '',
			'clientAssocie' => $this->devis->clientAssocie((int) (Acces::utilisateur()['id'] ?? 0)) !== false,
		]);
	}

	public function store(): void
	{
		if (!$this->csrfValide()) {
			Flight::halt(403, 'Session expirée. Veuillez réessayer.');
			return;
		}
		$utilisateur = Acces::utilisateur();
		if (($utilisateur['role'] ?? '') !== 'client') {
			Acces::refuser();
			return;
		}
		$clientId = $this->devis->clientAssocie((int) ($utilisateur['id'] ?? 0));
		$notePostee = $_POST['note_demande'] ?? '';
		$note = \is_string($notePostee) ? trim($notePostee) : '';
		if ($clientId === false) {
			$this->afficher('devis/create', [
				'titre' => 'Demander un devis',
				'erreurs' => ['Aucun profil client n’est associé à votre compte.'],
				'csrf' => Csrf::token(),
				'note' => $note,
				'clientAssocie' => false,
			]);
			return;
		}
		try {
			$id = $this->devis->demander($clientId, $note);
			$_SESSION['flash'] = 'Votre demande de devis a été envoyée au gestionnaire.';
			Flight::redirect('/devis/' . $id);
		} catch (Throwable) {
			$this->afficher('devis/create', [
				'titre' => 'Demander un devis',
				'erreurs' => ['La demande de devis n’a pas pu être enregistrée. Réessayez.'],
				'csrf' => Csrf::token(),
				'note' => $note,
				'clientAssocie' => true,
			]);
		}
	}

	public function show(string $id): void
	{
		$utilisateur = Acces::utilisateur();
		$gestionnaire = ($utilisateur['role'] ?? '') === 'gestionnaire';
		$peutVoirTous = \in_array($utilisateur['role'] ?? '', ['gestionnaire', 'administrateur'], true);
		$devis = $this->devis->trouver((int) $id, $peutVoirTous ? null : (int) ($utilisateur['id'] ?? 0));
		if ($devis === false) {
			Flight::response()->status($peutVoirTous ? 404 : 403);
			$this->afficher('errors/404', [
				'titre' => 'Devis introuvable',
				'message' => 'Ce devis est introuvable ou vous ne pouvez pas le consulter.',
				'urlRetour' => '/devis',
				'texteRetour' => 'Retour aux devis',
			]);
			return;
		}
		$this->afficherDetail($devis, $gestionnaire, ($utilisateur['role'] ?? '') === 'client', [], []);
	}

	public function preparer(string $id): void
	{
		if (!$this->csrfValide()) {
			Flight::halt(403, 'Session expirée. Veuillez réessayer.');
			return;
		}
		$utilisateur = Acces::utilisateur();
		if (($utilisateur['role'] ?? '') !== 'gestionnaire') {
			Acces::refuser();
			return;
		}
		$lignes = $this->lignesPostees();
		$remise = filter_var($_POST['montant_remise'] ?? 0, FILTER_VALIDATE_INT);
		$validitePostee = $_POST['date_validite'] ?? '';
		$statutPoste = $_POST['action_devis'] ?? '';
		$validite = \is_string($validitePostee) ? trim($validitePostee) : '';
		$statut = \is_string($statutPoste) ? $statutPoste : '';
		try {
			if ($remise === false) {
				throw new RuntimeException('Le montant de la remise doit être un nombre entier positif ou nul.');
			}
			$this->devis->preparer(
				(int) $id,
				(int) ($utilisateur['id'] ?? 0),
				$lignes,
				(int) $remise,
				$validite === '' ? null : $validite,
				$statut
			);
			$_SESSION['flash'] = $statut === 'envoye'
				? 'Le devis a été envoyé au client.'
				: 'Le brouillon du devis a été enregistré.';
		} catch (PDOException) {
			$_SESSION['flash'] = 'Le devis n’a pas pu être enregistré. Vérifiez les informations saisies.';
		} catch (RuntimeException $erreur) {
			$_SESSION['flash'] = $erreur->getMessage();
		} catch (Throwable) {
			$_SESSION['flash'] = 'Le devis n’a pas pu être enregistré. Réessayez.';
		}
		Flight::redirect('/devis/' . (int) $id);
	}

	public function decider(string $id): void
	{
		if (!$this->csrfValide()) {
			Flight::halt(403, 'Session expirée. Veuillez réessayer.');
			return;
		}
		$utilisateur = Acces::utilisateur();
		if (($utilisateur['role'] ?? '') !== 'client') {
			Acces::refuser();
			return;
		}
		$clientId = $this->devis->clientAssocie((int) ($utilisateur['id'] ?? 0));
		if ($clientId === false) {
			Acces::refuser();
			return;
		}
		try {
			$commandeId = $this->devis->decider(
				(int) $id,
				$clientId,
				(int) ($utilisateur['id'] ?? 0),
				\is_string($_POST['decision'] ?? null) ? $_POST['decision'] : ''
			);
			if ($commandeId !== null) {
				$_SESSION['flash'] = 'Le devis est accepté et la commande a été créée avec ses lignes.';
				Flight::redirect('/commandes/' . $commandeId);
				return;
			}
			$_SESSION['flash'] = 'Vous avez refusé le devis.';
		} catch (PDOException) {
			$_SESSION['flash'] = 'Votre décision n’a pas pu être enregistrée. Réessayez.';
		} catch (RuntimeException $erreur) {
			$_SESSION['flash'] = $erreur->getMessage();
		} catch (Throwable) {
			$_SESSION['flash'] = 'Votre décision n’a pas pu être enregistrée. Réessayez.';
		}
		Flight::redirect('/devis/' . (int) $id);
	}

	private function afficherDetail(array $devis, bool $gestionnaire, bool $estClient, array $erreurs, array $valeurs): void
	{
		$this->afficher('devis/show', [
			'titre' => 'Devis ' . $devis['numero'],
			'devis' => $devis,
			'estGestionnaire' => $gestionnaire,
			'estClient' => $estClient,
			'csrf' => Csrf::token(),
			'erreurs' => $erreurs,
			'valeurs' => $valeurs,
			'produits' => $gestionnaire ? $this->devis->produits() : [],
		]);
	}

	private function lignesPostees(): array
	{
		$produits = $_POST['produit_id'] ?? [];
		$quantites = $_POST['quantite'] ?? [];
		if (!\is_array($produits) || !\is_array($quantites)) {
			return [];
		}
		$lignes = [];
		foreach ($produits as $index => $produitId) {
			$quantite = $quantites[$index] ?? '';
			if ($produitId !== '' || $quantite !== '') {
				$lignes[] = ['produit_id' => $produitId, 'quantite' => $quantite];
			}
		}
		return $lignes;
	}

	private function csrfValide(): bool
	{
		return Csrf::verifier($_POST['csrf'] ?? null);
	}

	private function afficher(string $vue, array $donnees): void
	{
		$contenu = Flight::view()->fetch($vue, $donnees);
		Flight::render('layout', [
			'titre' => $donnees['titre'] ?? 'Devis',
			'contenu' => $contenu,
		]);
	}
}
