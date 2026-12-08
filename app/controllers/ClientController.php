<?php
namespace app\controllers;
use app\models\Client;
use app\utils\Acces;
use app\utils\Csrf;
use Flight;
use DateTimeImmutable;
use app\helpers\SearchHelper;
require_once __DIR__ . '/../models/Client.php';


class ClientController
{
    private Client $clientModel;
    private array $configurationRecherche = [
    'tri' => [
        'prenom' => 'prenom',
        'nom' => 'nom_famille',
        'email' => 'email',
        'date' => 'date_creation'
    ],

    'tri_defaut' => 'date',

    'filtres' => [
        'date_debut' => 'date',
        'date_fin' => 'date'
    ]
];

    public function __construct()
    {
        $this->clientModel = new Client(Flight::db());
    }

    /**
     * Liste des clients
     */
    public function index(): void
{
    $params = SearchHelper::getParams(
        $_GET,
        $this->configurationRecherche
    );

    $page = filter_var(
        $_GET['page'] ?? 1,
        FILTER_VALIDATE_INT
    );

    $page = ($page !== false && $page > 0) ? $page : 1;

    $limite = 10;
    $total = $this->clientModel->countFiltered($params);

    $nombrePages = (int) ceil($total / $limite);
      $page = $nombrePages > 0
        ? min($page, $nombrePages)
        : 1;

    $offset = ($page - 1) * $limite;

    $clients = $this->clientModel->getFiltered(
        $params,
        $limite,
        $offset
    );

    $urlPagination = SearchHelper::buildUrl('/clients', [
        'recherche' => $params['recherche'],
        'tri' => $params['tri'],
        'ordre' => strtolower($params['ordre']),
        ...$params['filtres']
    ]);

    Flight::render('clients/index', [
        'clients' => $clients,
        'page' => $page,
        'totalPages' => $nombrePages,
        'totalClients' => $total,
        'params' => $params,
        'urlPagination' => $urlPagination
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
    
            Flight::render('errors/404', [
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
    
            Flight::render('errors/404', [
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

        Flight::render('clients/show', [
            'client' => $client
        ]);
    }
/**
 * Afficher le formulaire de création.
 */
public function create(): void
{
    Flight::render('clients/create', [
        'erreurs' => [],
        'ancien' => [],
        'csrf' => Csrf::token(),
    ]);
}

/**
 * Traiter le formulaire de création.
 */
public function store(): void
{
    if (!Csrf::verifier($_POST['csrf'] ?? null)) {
        Acces::refuser();
    }

    $ancien = [
        'prenom' => trim($_POST['prenom'] ?? ''),
        'nom_famille' => trim($_POST['nom_famille'] ?? ''),
        'telephone' => trim($_POST['telephone'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'adresse' => trim($_POST['adresse'] ?? ''),
        'date_naissance' => trim($_POST['date_naissance'] ?? ''),
        'notes' => trim($_POST['notes'] ?? ''),
        'utilisateur_id' => trim($_POST['utilisateur_id'] ?? '')
    ];

    $erreurs = [];

    // Prénom
    if ($ancien['prenom'] === '') {
        $erreurs['prenom'] = 'Le prénom est obligatoire.';
    } elseif (mb_strlen($ancien['prenom']) > 100) {
        $erreurs['prenom'] = 'Le prénom est trop long.';
    }

    // Nom
    if ($ancien['nom_famille'] === '') {
        $erreurs['nom_famille'] = 'Le nom est obligatoire.';
    } elseif (mb_strlen($ancien['nom_famille']) > 100) {
        $erreurs['nom_famille'] = 'Le nom est trop long.';
    }

    // Téléphone et email : au moins un des deux
    if ($ancien['telephone'] === '' && $ancien['email'] === '') {
        $erreurs['contact'] = 'Un téléphone ou un email est obligatoire.';
    }

    if ($ancien['email'] !== '' && !filter_var($ancien['email'], FILTER_VALIDATE_EMAIL)) {
        $erreurs['email'] = 'Adresse email invalide.';
    }

    // Date de naissance
    if ($ancien['date_naissance'] !== '') {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $ancien['date_naissance']);

        if (!$date || $date->format('Y-m-d') !== $ancien['date_naissance']) {
            $erreurs['date_naissance'] = 'Date invalide.';
        } elseif ($date > new DateTimeImmutable('today')) {
            $erreurs['date_naissance'] = 'La date ne peut pas être dans le futur.';
        }
    }



    if (!empty($erreurs)) {
        Flight::render('clients/create', [
            'erreurs' => $erreurs,
            'ancien' => $ancien,
            'csrf' => Csrf::token(),
        ]);
        return;
    }

    $donnees = [
        'prenom' => $ancien['prenom'],
        'nom_famille' => $ancien['nom_famille'],
        'telephone' => $ancien['telephone'] !== '' ? $ancien['telephone'] : null,
        'email' => $ancien['email'] !== '' ? $ancien['email'] : null,
        'adresse' => $ancien['adresse'] !== '' ? $ancien['adresse'] : null,
        'date_naissance' => $ancien['date_naissance'] !== '' ? $ancien['date_naissance'] : null,
        'notes' => $ancien['notes'] !== '' ? $ancien['notes'] : null,
        'utilisateur_id' => null
    ];

    $id = $this->clientModel->create($donnees);

    Flight::redirect('/clients/' . $id);
}
public function edit(string $id): void
{
    $id = (int) $id;

    $client = $this->clientModel->getById($id);

    if (!$client) {
        Flight::response()->status(404);
        Flight::render('errors/404', [
    'titre' => 'Client introuvable',
    'message' => 'Le client recherché n’existe pas ou a été supprimé.',
    'urlRetour' => '/clients',
    'texteRetour' => 'Retour à la liste des clients'
]);
        return;
    }

    Flight::render('clients/edit', [
        'client' => $client,
        'erreurs' => []
    ]);
}
public function update(string $id): void
{
    $id = (int) $id;

    $client = $this->clientModel->getById($id);

    if (!$client) {
        Flight::response()->status(404);
        Flight::render('errors/404', [
    'titre' => 'Client introuvable',
    'message' => 'Le client recherché n’existe pas ou a été supprimé.',
    'urlRetour' => '/clients',
    'texteRetour' => 'Retour à la liste des clients'
]);
        return;
    }

    $donnees = [
        'prenom' => trim($_POST['prenom'] ?? ''),
        'nom_famille' => trim($_POST['nom_famille'] ?? ''),
        'telephone' => trim($_POST['telephone'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'adresse' => trim($_POST['adresse'] ?? ''),
        'date_naissance' => trim($_POST['date_naissance'] ?? ''),
        'notes' => trim($_POST['notes'] ?? '')
    ];

    $erreurs = [];

    // Prénom
    if ($donnees['prenom'] === '') {
        $erreurs['prenom'] = 'Le prénom est obligatoire.';
    }

    // Nom
    if ($donnees['nom_famille'] === '') {
        $erreurs['nom_famille'] = 'Le nom est obligatoire.';
    }

    // Téléphone ou email
    if ($donnees['telephone'] === '' && $donnees['email'] === '') {
        $erreurs['contact'] = 'Un téléphone ou un email est obligatoire.';
    }

    // Format email
    if (
        $donnees['email'] !== ''
        && !filter_var($donnees['email'], FILTER_VALIDATE_EMAIL)
    ) {
        $erreurs['email'] = 'Adresse email invalide.';
    }

    // Date de naissance
    if ($donnees['date_naissance'] !== '') {
        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $donnees['date_naissance']
        );

        if (
            !$date
            || $date->format('Y-m-d') !== $donnees['date_naissance']
        ) {
            $erreurs['date_naissance'] = 'Date invalide.';
        } elseif ($date > new DateTimeImmutable('today')) {
            $erreurs['date_naissance'] = 'La date ne peut pas être dans le futur.';
        }
    }

    if (!empty($erreurs)) {
        Flight::render('clients/edit', [
            'client' => array_merge($client, $donnees),
            'erreurs' => $erreurs
        ]);
        return;
    }

    // Transformer les chaînes vides en NULL
    foreach (['telephone', 'email', 'adresse', 'date_naissance', 'notes'] as $champ) {
        if ($donnees[$champ] === '') {
            $donnees[$champ] = null;
        }
    }

    $this->clientModel->update($id, $donnees);

    Flight::redirect('/clients/' . $id);
}
public function destroy(string $id): void
{
    $id = (int) $id;

    $client = $this->clientModel->getById($id);

    if (!$client) {
        Flight::response()->status(404);
        Flight::render('errors/404', [
    'titre' => 'Client introuvable',
    'message' => 'Le client recherché n’existe pas ou a été supprimé.',
    'urlRetour' => '/clients',
    'texteRetour' => 'Retour à la liste des clients'
]);
        return;
    }

    $this->clientModel->delete($id);

    Flight::redirect('/clients');
}
}
