<?php
namespace app\controllers;

use app\models\Devis;
use app\utils\Acces;
use app\utils\Csrf;
use Flight;
use PDOException;
use RuntimeException;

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
				'erreurs' => ['formulaire' => 'Aucun profil client n’est associé à votre compte.'],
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
		} catch (PDOException) {
			$this->afficher('devis/create', [
				'titre' => 'Demander un devis',
				'erreurs' => ['formulaire' => 'La demande de devis n’a pas pu être enregistrée. Réessayez.'],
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
		$post = $_POST;
		$valeurs = $this->valeursPreparation($post);
		$erreurs = [];
		$remiseBrute = $post['montant_remise'] ?? '0';
		$remise = \is_scalar($remiseBrute) ? filter_var($remiseBrute, FILTER_VALIDATE_INT) : false;
		$validiteBrute = $post['date_validite'] ?? '';
		$validite = \is_string($validiteBrute) ? trim($validiteBrute) : '';
		$statutBrut = $post['action_devis'] ?? '';
		$statut = \is_string($statutBrut) ? $statutBrut : '';
		if ($remise === false || $remise < 0) {
			$erreurs['montant_remise'] = 'La remise doit être un entier positif ou nul.';
		}
		if (!in_array($statut, ['brouillon', 'envoye'], true)) {
			$erreurs['action_devis'] = 'Choisissez une action valide pour le devis.';
		}
		if (array_key_exists('date_validite', $post) && !\is_string($validiteBrute)) {
			$erreurs['date_validite'] = 'La date de validité est invalide.';
		}
		if ((array_key_exists('produit_id', $post) && !\is_array($post['produit_id']))
			|| (array_key_exists('quantite', $post) && !\is_array($post['quantite']))) {
			$erreurs['lignes'] = 'Les lignes de produits sont invalides.';
		}
		$lignes = $this->lignesPostees($valeurs, $erreurs);
		$aErreurSurUneLigne = false;
		foreach (array_keys($erreurs) as $champ) {
			if (preg_match('/^(produit_id|quantite)_\d+$/D', $champ)) {
				$aErreurSurUneLigne = true;
				break;
			}
		}
		if ($statut === 'envoye' && $lignes === [] && !$aErreurSurUneLigne && !isset($erreurs['lignes'])) {
			$erreurs['lignes'] = 'Ajoutez au moins une ligne avant d’envoyer le devis.';
		}
		if ($erreurs !== []) {
			$this->afficherDevisGestionnaire((int) $id, $erreurs, $valeurs);
			return;
		}
		try {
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
			$this->afficherDevisGestionnaire(
				(int) $id,
				['formulaire' => 'Le devis n’a pas pu être enregistré. Vérifiez les produits et les quantités.'],
				$valeurs
			);
			return;
		} catch (RuntimeException $erreur) {
			$champ = 'formulaire';
			if (strpos($erreur->getMessage(), 'validité') !== false) {
				$champ = 'date_validite';
			} elseif (strpos($erreur->getMessage(), 'Produit') !== false
				|| strpos($erreur->getMessage(), 'quantité') !== false
				|| strpos($erreur->getMessage(), 'ligne') !== false) {
				$champ = 'lignes';
			}
			$this->afficherDevisGestionnaire((int) $id, [$champ => $erreur->getMessage()], $valeurs);
			return;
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
		$decisionPostee = $_POST['decision'] ?? '';
		$decision = \is_string($decisionPostee) ? $decisionPostee : '';
		try {
			$commandeId = $this->devis->decider(
				(int) $id,
				$clientId,
				(int) ($utilisateur['id'] ?? 0),
				$decision
			);
			if ($commandeId !== null) {
				$_SESSION['flash'] = 'Le devis est accepté et la commande a été créée avec ses lignes.';
				Flight::redirect('/commandes/' . $commandeId);
				return;
			}
			$_SESSION['flash'] = 'Vous avez refusé le devis.';
		} catch (PDOException) {
			$this->afficherDevisClient((int) $id, (int) $utilisateur['id'], [
				'decision' => 'Votre décision n’a pas pu être enregistrée. Réessayez.',
			], ['decision' => $decision]);
			return;
		} catch (RuntimeException $erreur) {
			$this->afficherDevisClient(
				(int) $id,
				(int) $utilisateur['id'],
				['decision' => $erreur->getMessage()],
				['decision' => $decision]
			);
			return;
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

	private function afficherDevisGestionnaire(int $id, array $erreurs, array $valeurs): void
	{
		$devis = $this->devis->trouver($id);
		if ($devis === false) {
			Flight::response()->status(404);
			$this->afficher('errors/404', [
				'titre' => 'Devis introuvable',
				'message' => 'Ce devis est introuvable.',
				'urlRetour' => '/devis',
				'texteRetour' => 'Retour aux devis',
			]);
			return;
		}
		$this->afficherDetail($devis, true, false, $erreurs, $valeurs);
	}

	private function afficherDevisClient(int $id, int $utilisateurId, array $erreurs, array $valeurs): void
	{
		$devis = $this->devis->trouver($id, $utilisateurId);
		if ($devis === false) {
			Flight::response()->status(404);
			$this->afficher('errors/404', [
				'titre' => 'Devis introuvable',
				'message' => 'Ce devis est introuvable.',
				'urlRetour' => '/devis',
				'texteRetour' => 'Retour aux devis',
			]);
			return;
		}
		$this->afficherDetail($devis, false, true, $erreurs, $valeurs);
	}

	private function valeursPreparation(array $post): array
	{
		$produits = $post['produit_id'] ?? [];
		$quantites = $post['quantite'] ?? [];
		$valeurs = [
			'produit_id' => \is_array($produits) ? array_values($produits) : [],
			'quantite' => \is_array($quantites) ? array_values($quantites) : [],
			'montant_remise' => \is_scalar($post['montant_remise'] ?? null) ? (string) $post['montant_remise'] : '',
			'date_validite' => \is_string($post['date_validite'] ?? null) ? trim($post['date_validite']) : '',
			'action_devis' => \is_string($post['action_devis'] ?? null) ? $post['action_devis'] : '',
		];
		foreach (['produit_id', 'quantite'] as $champ) {
			foreach ($valeurs[$champ] as $index => $valeur) {
				if (!\is_scalar($valeur)) {
					$valeurs[$champ][$index] = '';
				}
			}
		}
		return $valeurs;
	}

	private function lignesPostees(array $valeurs, array &$erreurs): array
	{
		$produits = $valeurs['produit_id'] ?? [];
		$quantites = $valeurs['quantite'] ?? [];
		if (!\is_array($produits) || !\is_array($quantites)) {
			$erreurs['lignes'] = 'Les lignes de produits sont invalides.';
			return [];
		}
		$produitsDisponibles = array_map('intval', array_column($this->devis->produits(), 'id'));
		$lignes = [];
		$nombreLignes = max(count($produits), count($quantites));
		for ($index = 0; $index < $nombreLignes; $index++) {
			$produitBrut = $produits[$index] ?? '';
			$quantiteBrute = $quantites[$index] ?? '';
			if ($produitBrut === '' && $quantiteBrute === '') {
				continue;
			}
			$produitId = \is_scalar($produitBrut) ? filter_var($produitBrut, FILTER_VALIDATE_INT) : false;
			$quantite = \is_scalar($quantiteBrute) ? filter_var($quantiteBrute, FILTER_VALIDATE_INT) : false;
			$produitDisponible = $produitId !== false
				&& $produitId > 0
				&& in_array($produitId, $produitsDisponibles, true);
			if (!$produitDisponible) {
				$erreurs['produit_id_' . $index] = 'Choisissez un produit disponible.';
			}
			if ($quantite === false || $quantite <= 0) {
				$erreurs['quantite_' . $index] = 'La quantité doit être un entier supérieur à zéro.';
			}
			if ($produitDisponible && $quantite !== false && $quantite > 0) {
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
