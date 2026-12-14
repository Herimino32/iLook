<?php
namespace app\controllers;

use app\models\Commande;
use app\utils\Acces;
use app\utils\Csrf;
use Flight;
use PDOException;
use RuntimeException;

class CommandeController
{
	private Commande $commandes;

	public function __construct()
	{
		$this->commandes = new Commande(Flight::db());
	}

	public function index(): void
	{
		$utilisateur = Acces::utilisateur();
		$estGestionnaire = ($utilisateur['role'] ?? '') === 'gestionnaire';
		$estClient = ($utilisateur['role'] ?? '') === 'client';
		$peutVoirToutes = in_array($utilisateur['role'] ?? '', ['gestionnaire', 'administrateur'], true);
		$panier = [];
		$totalPanier = 0;
		if ($estClient) {
			$quantites = is_array($_SESSION['panier'] ?? null) ? $_SESSION['panier'] : [];
			foreach ($this->commandes->produits() as $produit) {
				$idProduit = (int) $produit['id'];
				$quantite = filter_var($quantites[$idProduit] ?? $quantites[(string) $idProduit] ?? null, FILTER_VALIDATE_INT);
				if ($quantite === false || $quantite <= 0) {
					continue;
				}
				$produit['quantite'] = $quantite;
				$produit['sous_total'] = $quantite * (int) $produit['prix_vente'];
				$panier[] = $produit;
				$totalPanier += $produit['sous_total'];
			}
		}
		$this->afficher('commandes/index', [
			'titre' => 'Commandes',
			'commandes' => $this->commandes->lister($peutVoirToutes ? null : (int) $utilisateur['id']),
			'estGestionnaire' => $estGestionnaire,
			'estClient' => $estClient,
			'peutCreer' => $estGestionnaire,
			'panier' => $panier,
			'totalPanier' => $totalPanier,
			'csrf' => Csrf::token(),
		]);
	}

	public function ajouterAuPanier(): void
	{
		if (!$this->csrfValide()) {
			Flight::halt(403, 'Session expirée. Veuillez réessayer.');
			return;
		}
		if ((Acces::utilisateur()['role'] ?? '') !== 'client') {
			Acces::refuser();
			return;
		}
		$id = filter_var($_POST['produit_id'] ?? null, FILTER_VALIDATE_INT);
		$quantite = filter_var($_POST['quantite'] ?? null, FILTER_VALIDATE_INT);
		$produit = false;
		foreach ($this->commandes->produits() as $candidat) {
			if ((int) $candidat['id'] === $id) {
				$produit = $candidat;
				break;
			}
		}
		$panier = is_array($_SESSION['panier'] ?? null) ? $_SESSION['panier'] : [];
		$quantiteActuelle = (int) ($panier[(string) $id] ?? 0);
		if ($produit === false || $quantite === false || $quantite <= 0
			|| $quantiteActuelle + $quantite > (int) $produit['stock']) {
			$_SESSION['flash'] = 'Produit indisponible ou quantité supérieure au stock.';
		} else {
			$panier[(string) $id] = $quantiteActuelle + $quantite;
			$_SESSION['panier'] = $panier;
			$_SESSION['flash'] = 'Le produit a été ajouté à votre panier.';
		}
		Flight::redirect('/commandes');
	}

	public function modifierPanier(): void
	{
		if (!$this->csrfValide()) {
			Flight::halt(403, 'Session expirée. Veuillez réessayer.');
			return;
		}
		if ((Acces::utilisateur()['role'] ?? '') !== 'client') {
			Acces::refuser();
			return;
		}
		$quantites = $_POST['quantite'] ?? null;
		if (!is_array($quantites)) {
			$_SESSION['flash'] = 'Le panier n’a pas pu être mis à jour.';
			Flight::redirect('/commandes');
			return;
		}
		$produits = [];
		foreach ($this->commandes->produits() as $produit) {
			$produits[(string) $produit['id']] = $produit;
		}
		$nouveauPanier = [];
		foreach ($quantites as $idBrut => $quantiteBrute) {
			$id = filter_var($idBrut, FILTER_VALIDATE_INT);
			$quantite = filter_var($quantiteBrute, FILTER_VALIDATE_INT);
			if ($id === false || !isset($produits[(string) $id]) || $quantite === false || $quantite < 0
				|| $quantite > (int) $produits[(string) $id]['stock']) {
				$_SESSION['flash'] = 'Une quantité est invalide ou dépasse le stock disponible.';
				Flight::redirect('/commandes');
				return;
			}
			if ($quantite > 0) {
				$nouveauPanier[(string) $id] = $quantite;
			}
		}
		$_SESSION['panier'] = $nouveauPanier;
		$_SESSION['flash'] = 'Votre panier a été mis à jour.';
		Flight::redirect('/commandes');
	}

	public function validerPanier(): void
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
		$clientId = $this->commandes->clientAssocie((int) $utilisateur['id']);
		$quantites = is_array($_SESSION['panier'] ?? null) ? $_SESSION['panier'] : [];
		$produits = [];
		foreach ($this->commandes->produits() as $produit) {
			$produits[(string) $produit['id']] = $produit;
		}
		$lignes = [];
		foreach ($quantites as $idBrut => $quantiteBrute) {
			$id = filter_var($idBrut, FILTER_VALIDATE_INT);
			$quantite = filter_var($quantiteBrute, FILTER_VALIDATE_INT);
			if ($id === false || !isset($produits[(string) $id]) || $quantite === false || $quantite <= 0
				|| $quantite > (int) $produits[(string) $id]['stock']) {
				$_SESSION['flash'] = 'Le panier contient un produit indisponible ou une quantité supérieure au stock.';
				Flight::redirect('/commandes');
				return;
			}
			$lignes[] = ['produit_id' => $id, 'quantite' => $quantite];
		}
		if ($clientId === false || $lignes === []) {
			$_SESSION['flash'] = $clientId === false
				? 'Aucun profil client n’est associé à votre compte.'
				: 'Votre panier est vide.';
			Flight::redirect('/commandes');
			return;
		}
		try {
			$idCommande = $this->commandes->creer($clientId, (int) $utilisateur['id'], $lignes);
			unset($_SESSION['panier']);
			$_SESSION['flash'] = 'Votre commande a été enregistrée et transmise au gestionnaire.';
			Flight::redirect('/commandes/' . $idCommande);
		} catch (PDOException|RuntimeException) {
			$_SESSION['flash'] = 'La commande n’a pas pu être créée. Vérifiez votre panier et réessayez.';
			Flight::redirect('/commandes');
		}
	}

	public function create(): void
	{
		$this->afficher('commandes/create', $this->donneesFormulaire());
	}

	public function store(): void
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
		$erreurs = [];
		$clientPoste = $post['client_id'] ?? null;
		$clientId = is_scalar($clientPoste) ? filter_var($clientPoste, FILTER_VALIDATE_INT) : false;
		$clientIds = array_map('intval', array_column($this->commandes->clients(), 'id'));
		if ($clientId === false || $clientId <= 0 || !in_array($clientId, $clientIds, true)) {
			$erreurs['client_id'] = 'Veuillez sélectionner un client valide.';
		}
		$lignes = $this->lignesPostees($post, $erreurs);
		if ($erreurs !== []) {
			$this->afficher('commandes/create', $this->donneesFormulaire($erreurs, $post));
			return;
		}
		try {
			$id = $this->commandes->creer((int) $clientId, (int) $utilisateur['id'], $lignes);
			$_SESSION['flash'] = 'La commande a été créée.';
			Flight::redirect('/commandes/' . $id);
		} catch (PDOException) {
			$this->afficher('commandes/create', $this->donneesFormulaire(
				['lignes' => 'La commande n’a pas pu être créée. Vérifiez les produits et les quantités.'],
				$post
			));
		} catch (RuntimeException $erreur) {
			$this->afficher('commandes/create', $this->donneesFormulaire(
				['lignes' => $erreur->getMessage()],
				$post
			));
		}
	}

	public function show(string $id): void
	{
		$this->afficherDetailCommande((int) $id, [], []);
	}

	private function afficherDetailCommande(int $id, array $erreurs, array $valeurs): void
	{
		$utilisateur = Acces::utilisateur();
		$manager = ($utilisateur['role'] ?? '') === 'gestionnaire';
		$peutVoirToutes = in_array($utilisateur['role'] ?? '', ['gestionnaire', 'administrateur'], true);
		$commande = $this->commandes->trouver($id, $peutVoirToutes ? null : (int) $utilisateur['id']);
		if ($commande === false) {
			Flight::response()->status($peutVoirToutes ? 404 : 403);
			$this->afficher('errors/404', [
				'titre' => 'Commande introuvable',
				'message' => 'Cette commande est introuvable ou vous ne pouvez pas la consulter.',
				'urlRetour' => '/commandes',
				'texteRetour' => 'Retour aux commandes',
			]);
			return;
		}
		$this->afficher('commandes/show', [
			'titre' => 'Commande ' . $commande['numero'],
			'commande' => $commande,
			'estGestionnaire' => $manager,
			'produits' => $this->commandes->produits(),
			'csrf' => Csrf::token(),
			'erreurs' => $erreurs,
			'valeurs' => $valeurs,
		]);
	}

	public function updateLines(string $id): void
	{
		if (!$this->csrfValide()) {
			Flight::halt(403, 'Session expirée. Veuillez réessayer.');
			return;
		}
		if ((Acces::utilisateur()['role'] ?? '') !== 'gestionnaire') {
			Acces::refuser();
			return;
		}
		$post = $_POST;
		$erreurs = [];
		$lignes = $this->lignesPostees($post, $erreurs);
		if ($erreurs !== []) {
			$this->afficherDetailCommande((int) $id, $erreurs, $post);
			return;
		}
		try {
			$this->commandes->remplacerLignes((int) $id, $lignes);
			$_SESSION['flash'] = 'Les lignes de la commande ont été mises à jour.';
			Flight::redirect('/commandes/' . (int) $id);
		} catch (PDOException) {
			$this->afficherDetailCommande(
				(int) $id,
				['lignes' => 'La commande n’a pas pu être modifiée. Vérifiez les produits et les quantités.'],
				$post
			);
		} catch (RuntimeException $erreur) {
			$this->afficherDetailCommande((int) $id, ['lignes' => $erreur->getMessage()], $post);
		}
	}

	public function changerStatut(string $id): void
	{
		if (!$this->csrfValide()) {
			Flight::halt(403, 'Session expirée. Veuillez réessayer.');
			return;
		}
		if ((Acces::utilisateur()['role'] ?? '') !== 'gestionnaire') {
			Acces::refuser();
			return;
		}
		$post = $_POST;
		$statut = $post['statut'] ?? '';
		try {
			if (!is_string($statut)) {
				throw new RuntimeException('Sélectionnez un statut valide.');
			}
			$this->commandes->changerStatut((int) $id, $statut, (int) (Acces::utilisateur()['id'] ?? 0));
            \app\utils\JournalAudit::enregistrer('CHANGEMENT_STATUT_COMMANDE','Commande',(int)$id,(int)(Acces::utilisateur()['id']??0),['nouveau_statut'=>$statut]);
			$_SESSION['flash'] = 'Le statut de la commande a été mis à jour.';
			Flight::redirect('/commandes/' . (int) $id);
		} catch (PDOException) {
			$this->afficherDetailCommande(
				(int) $id,
				['statut' => 'Le changement de statut n’a pas été effectué.'],
				$post
			);
		} catch (RuntimeException $erreur) {
			$this->afficherDetailCommande((int) $id, ['statut' => $erreur->getMessage()], $post);
		}
	}

	private function donneesFormulaire(array $erreurs = [], array $valeurs = []): array
	{
		$utilisateur = Acces::utilisateur();
		$gestionnaire = ($utilisateur['role'] ?? '') === 'gestionnaire';
		return [
			'titre' => 'Nouvelle commande',
			'clients' => $gestionnaire ? $this->commandes->clients() : [],
			'produits' => $this->commandes->produits(),
			'clientAssocie' => $gestionnaire ? false : $this->commandes->clientAssocie((int) ($utilisateur['id'] ?? 0)),
			'estGestionnaire' => $gestionnaire,
			'csrf' => Csrf::token(),
			'erreurs' => $erreurs,
			'valeurs' => $valeurs,
		];
	}

	private function lignesPostees(array $post, array &$erreurs): array
	{
		$produits = $post['produit_id'] ?? [];
		$quantites = $post['quantite'] ?? [];
		if (!is_array($produits) || !is_array($quantites)) {
			$erreurs['lignes'] = 'Les lignes doivent être envoyées sous forme de tableau.';
			return [];
		}
		$produitsValides = array_map('intval', array_column($this->commandes->produits(), 'id'));
		$produits = array_values($produits);
		$quantites = array_values($quantites);
		$lignes = [];
		$nombreLignes = max(count($produits), count($quantites));
		$aUneSaisie = false;
		for ($index = 0; $index < $nombreLignes; $index++) {
			$produitBrut = $produits[$index] ?? '';
			$quantiteBrute = $quantites[$index] ?? '';
			if ($produitBrut === '' && $quantiteBrute === '') {
				continue;
			}
			$aUneSaisie = true;
			$produitId = is_scalar($produitBrut) ? filter_var($produitBrut, FILTER_VALIDATE_INT) : false;
			$quantite = is_scalar($quantiteBrute) ? filter_var($quantiteBrute, FILTER_VALIDATE_INT) : false;
			if ($produitId === false || $produitId <= 0 || !in_array($produitId, $produitsValides, true)) {
				$erreurs['produit_id_' . $index] = 'Choisissez un produit disponible.';
			}
			if ($quantite === false || $quantite <= 0) {
				$erreurs['quantite_' . $index] = 'La quantité doit être un entier supérieur à zéro.';
			}
			if ($produitId !== false && $produitId > 0 && in_array($produitId, $produitsValides, true)
				&& $quantite !== false && $quantite > 0) {
				$lignes[] = ['produit_id' => $produitId, 'quantite' => $quantite];
			}
		}
		if ($lignes === [] && !$aUneSaisie) {
			$erreurs['lignes'] = 'Ajoutez au moins une ligne de produit.';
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
			'titre' => $donnees['titre'] ?? 'Commandes',
			'contenu' => $contenu,
		]);
	}
}
