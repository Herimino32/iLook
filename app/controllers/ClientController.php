<?php
namespace app\controllers;
use app\models\Client;
use app\utils\Acces;
use app\utils\Csrf;
use app\utils\JournalAudit;
use app\utils\Vue;
use Flight;
use DateTimeImmutable;
use PDOException;
use RuntimeException;
use app\helpers\SearchHelper;
require_once __DIR__ . '/../models/Client.php';
use app\helpers\ConfigRecherche;



class ClientController
{
    private Client $clientModel;
    private array $configurationRecherche;
  

   public function __construct()
{
    $this->clientModel = new Client(Flight::db());
    $this->configurationRecherche = ConfigRecherche::depuis(Client::class);
}

    /**
     * Liste des clients
     */
       public function index(): void
    {
        $this->afficherListe(false);
    }

    public function supprimes(): void
    {
        if (!Acces::aRole('administrateur')) {
            Acces::refuser();
            return;
        }
        $this->afficherListe(true);
    }

    private function afficherListe(bool $supprimes): void
    {
        $configuration = $this->configurationRecherche;
        $configuration['url'] = $supprimes ? '/clients/supprimes' : '/clients';
        $params = SearchHelper::getParams($_GET, $configuration);

        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = ($page !== false && $page > 0) ? $page : 1;

        $limite = 10;
        $total = $this->clientModel->countFiltered($params, $supprimes);

        $nombrePages = (int) ceil($total / $limite);
        $page = $nombrePages > 0 ? min($page, $nombrePages) : 1;

        $offset = ($page - 1) * $limite;

        $clients = $this->clientModel->getFiltered($params, $limite, $offset, $supprimes);

        Vue::rendre('clients/index', [
            'clients'       => $clients,
            'page'          => $page,
            'totalPages'    => $nombrePages,
            'totalClients'  => $total,
            'params'        => $params,
            'configuration' => $configuration,
            'csrf'          => Csrf::token(),
            'afficherSupprimes' => $supprimes,
        ]);
    }
    /**
     * Détail d'un client
     */
    public function show(string $id): void
    {
        $id = (int) $id;
    
        if ($id <= 0) {
            Flight::response()->status(404);
    
            Vue::rendre('errors/404', [
    'titre' => 'Client introuvable',
    'message' => 'Le client recherché n’existe pas ou a été supprimé.',
    'urlRetour' => '/clients',
    'texteRetour' => 'Retour à la liste des clients'
]);
            return;
        }
    
        $client = $this->clientModel->getById($id);
    
        if ($client === false) {
            Flight::response()->status(404);
    
            Vue::rendre('errors/404', [
    'titre' => 'Client introuvable',
    'message' => 'Le client recherché n’existe pas ou a été supprimé.',
    'urlRetour' => '/clients',
    'texteRetour' => 'Retour à la liste des clients'
]);
            return;
        }

        $utilisateur = Acces::utilisateur();
        if (
            $utilisateur !== null
            && ($utilisateur['role'] ?? null) === 'client'
            && (int) $client['utilisateur_id'] !== (int) ($utilisateur['id'] ?? 0)
        ) {
            Acces::refuser();
        }

        Vue::rendre('clients/show', [
            'client' => $client
        ]);
    }
/**
 * Afficher le formulaire de création.
 */
public function create(): void
{
    Vue::rendre('clients/create', [
        'erreurs' => [],
        'ancien' => [],
        'csrf' => Csrf::token(),
    ]);
}

/**
 * Traiter le formulaire de création.
 */

public function edit(string $id): void
{
    $id = (int) $id;

    $client = $this->clientModel->getById($id);

    if (!$client) {
        $this->clientIntrouvable();
        return;
    }

    Vue::rendre('clients/edit', [
        'client' => $client,
        'erreurs' => [],
        'csrf'    => Csrf::token(),
    ]);
}
public function store(): void
{
    if (!Csrf::verifier($_POST['csrf'] ?? null)) {
        Acces::refuser();
    }

    $donnees = $this->lireFormulaire();
    $erreurs = $this->valider($donnees);

    if ($erreurs) {
        Vue::rendre('clients/create', [
            'erreurs' => $erreurs,
            'ancien'  => $donnees,
            'csrf'    => Csrf::token(),
        ]);
        return;
    }

    $donnees = $this->videEnNull($donnees) + ['utilisateur_id' => null];
    $id = $this->clientModel->create($donnees);

    $_SESSION['flash'] = 'Le client a été créé.';
    Flight::redirect('/clients/' . $id);
}

public function update(string $id): void
{
    if (!Csrf::verifier($_POST['csrf'] ?? null)) {
        Acces::refuser();
    }

    $id = (int) $id;
    $client = $this->clientModel->getById($id);

    if (!$client) {
        $this->clientIntrouvable();
        return;
    }

    $donnees = $this->lireFormulaire();
    $erreurs = $this->valider($donnees);

    if ($erreurs) {
        Vue::rendre('clients/edit', [
            'client'  => array_merge($client, $donnees),
            'erreurs' => $erreurs,
            'csrf'    => Csrf::token(),
        ]);
        return;
    }

    $this->clientModel->update($id, $this->videEnNull($donnees));

    $_SESSION['flash'] = 'Les informations du client ont été mises à jour.';
    Flight::redirect('/clients/' . $id);
}
public function destroy(string $id): void
{
    $this->exigerGestionnaire();

    if (!Csrf::verifier($_POST['csrf'] ?? null)) {
        Acces::refuser();
    }

    $id = (int) $id;
    $client = $id > 0 ? $this->clientModel->getById($id) : false;

    if (!$client) {
        $this->clientIntrouvable();
        return;
    }

    if (!$this->clientModel->delete($id)) {
        $this->clientIntrouvable();
        return;
    }

    JournalAudit::enregistrer('SUPPRESSION_LOGIQUE','Client',$id,(int)(Acces::utilisateur()['id']??0));
    $_SESSION['flash'] = 'Le client a été déplacé dans les éléments supprimés.';
    Flight::redirect('/clients');
}

public function forceDelete(string $id): void
{
    if (!Acces::aRole('administrateur')) {
        Acces::refuser();
        return;
    }
    if (!Csrf::verifier($_POST['csrf'] ?? null)) {
        Acces::refuser();
        return;
    }

    try {
        if (!$this->clientModel->forceDelete((int) $id)) {
            $this->clientIntrouvable();
            return;
        }
    } catch (RuntimeException $erreur) {
        Flight::halt(409, $erreur->getMessage());
        return;
    } catch (PDOException) {
        Flight::halt(409, 'Suppression impossible : ce client est lié à des devis ou des commandes.');
        return;
    }

    JournalAudit::enregistrer('SUPPRESSION_DEFINITIVE','Client',(int)$id,(int)(Acces::utilisateur()['id']??0));
    $_SESSION['flash'] = 'Le client a été supprimé définitivement.';
    Flight::redirect('/clients/supprimes');
}

/** Réservé aux gestionnaires. */
private function exigerGestionnaire(): void
{
    $utilisateur = Acces::utilisateur();

    if (($utilisateur['role'] ?? null) !== 'gestionnaire') {
        Acces::refuser();
    }
}

    private function clientIntrouvable(): void
    {
        Flight::response()->status(404);
        Vue::rendre('errors/404', [
            'titre'       => 'Client introuvable',
            'message'     => 'Le client recherché n’existe pas ou a été supprimé.',
            'urlRetour'   => '/clients',
            'texteRetour' => 'Retour à la liste des clients',
        ]);
    }
    /** Lit et nettoie les champs du formulaire. */
private function lireFormulaire(): array
{
    $champs = ['prenom', 'nom_famille', 'telephone', 'email', 'adresse', 'date_naissance', 'notes'];
    $donnees = [];

    foreach ($champs as $champ) {
        $valeur = $_POST[$champ] ?? '';
        $donnees[$champ] = is_string($valeur) ? trim($valeur) : '';
    }

    return $donnees;
}

/** Retourne le tableau des erreurs (vide si tout est valide). */
private function valider(array $d): array
{
    $erreurs = [];

    foreach (['prenom' => 'Le prénom', 'nom_famille' => 'Le nom'] as $champ => $libelle) {
        if ($d[$champ] === '') {
            $erreurs[$champ] = "$libelle est obligatoire.";
        } elseif (mb_strlen($d[$champ]) > 100) {
            $erreurs[$champ] = "$libelle est trop long.";
        }
    }

    if ($d['telephone'] === '' && $d['email'] === '') {
        $erreurs['contact'] = 'Un téléphone ou un email est obligatoire.';
    }

    if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
        $erreurs['email'] = 'Adresse email invalide.';
    }

    if ($d['date_naissance'] !== '') {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $d['date_naissance']);

        if (!$date || $date->format('Y-m-d') !== $d['date_naissance']) {
            $erreurs['date_naissance'] = 'Date invalide.';
        } elseif ($date > new DateTimeImmutable('today')) {
            $erreurs['date_naissance'] = 'La date ne peut pas être dans le futur.';
        }
    }

    return $erreurs;
}

/** Chaînes vides → NULL pour les champs facultatifs. */
private function videEnNull(array $d): array
{
    foreach (['telephone', 'email', 'adresse', 'date_naissance', 'notes'] as $champ) {
        if ($d[$champ] === '') {
            $d[$champ] = null;
        }
    }

    return $d;
}
}
