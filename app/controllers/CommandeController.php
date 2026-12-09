<?php
namespace app\controllers;

use app\models\Commande;
use app\utils\Acces;
use app\utils\Csrf;
use Flight;
use RuntimeException;
use Throwable;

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
		$peutVoirToutes = in_array($utilisateur['role'] ?? '', ['gestionnaire', 'administrateur'], true);
		$this->afficher('commandes/index', [
			'titre' => 'Commandes',
			'commandes' => $this->commandes->lister($peutVoirToutes ? null : (int) $utilisateur['id']),
			'estGestionnaire' => $estGestionnaire,
			'peutCreer' => $estGestionnaire,
		]);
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
		$clientId = filter_var($_POST['client_id'] ?? null, FILTER_VALIDATE_INT);
		$lignes = $this->lignesPostees();
		$erreurs = [];
		if ($clientId === false || $clientId === null || $clientId <= 0) {
			$erreurs[] = 'Veuillez sélectionner un client valide.';
		}
		if ($lignes === []) {
			$erreurs[] = 'Ajoutez au moins un produit avec une quantité valide.';
		}
		if ($erreurs !== []) {
			$this->afficher('commandes/create', $this->donneesFormulaire($erreurs, $_POST));
			return;
		}
		try {
			$id = $this->commandes->creer((int) $clientId, (int) $utilisateur['id'], $lignes);
			$_SESSION['flash'] = 'La commande a été créée.';
			Flight::redirect('/commandes/' . $id);
		} catch (Throwable) {
			$this->afficher('commandes/create', $this->donneesFormulaire(
				['La commande n’a pas pu être créée. Vérifiez les informations saisies.'], $_POST
			));
		}
	}

	public function show(string $id): void
	{
		$utilisateur = Acces::utilisateur();
		$manager = ($utilisateur['role'] ?? '') === 'gestionnaire';
		$peutVoirToutes = in_array($utilisateur['role'] ?? '', ['gestionnaire', 'administrateur'], true);
		$commande = $this->commandes->trouver((int) $id, $peutVoirToutes ? null : (int) $utilisateur['id']);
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
			'erreurs' => [],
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
		try {
			$this->commandes->remplacerLignes((int) $id, $this->lignesPostees());
			$_SESSION['flash'] = 'Les lignes de la commande ont été mises à jour.';
			Flight::redirect('/commandes/' . (int) $id);
		} catch (Throwable) {
			$_SESSION['flash'] = 'La commande n’a pas pu être modifiée.';
			Flight::redirect('/commandes/' . (int) $id);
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
		try {
			$this->commandes->changerStatut((int) $id, (string) ($_POST['statut'] ?? ''));
			$_SESSION['flash'] = 'Le statut de la commande a été mis à jour.';
		} catch (Throwable) {
			$_SESSION['flash'] = 'Le changement de statut n’a pas été effectué.';
		}
		Flight::redirect('/commandes/' . (int) $id);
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

	private function lignesPostees(): array
	{
		$produits = $_POST['produit_id'] ?? [];
		$quantites = $_POST['quantite'] ?? [];
		if (!is_array($produits) || !is_array($quantites)) {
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
			'titre' => $donnees['titre'] ?? 'Commandes',
			'contenu' => $contenu,
		]);
	}
}
