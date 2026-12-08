<?php
namespace app\controllers;
use app\models\Client;
use app\utils\Acces;
use app\utils\Csrf;
use Flight;
use DateTimeImmutable;
require_once __DIR__ . '/../models/Client.php';

class ClientController
{
    private Client $clientModel;

    public function __construct()
    {
        $this->clientModel = new Client(Flight::db());
    }

    /**
     * Liste des clients
     */
    public function index(): void
    {
        $clients = $this->clientModel->getAll();

        Flight::render('clients/index', [
            'clients' => $clients
        ]);
    }

    /**
     * Détail d'un client
     */
    public function show(string $id): void
    {
            $id = (int) $id;

        if ($id <= 0) {
            Flight::halt(404, 'Client introuvable');
            return;
        }

        $client = $this->clientModel->getById($id);

        if ($client === false) {
            Flight::halt(404, 'Client introuvable');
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

}
