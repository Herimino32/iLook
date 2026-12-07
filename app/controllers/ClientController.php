<?php
namespace app\controllers;
use app\models\Client;
use Flight;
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

        Flight::render('clients/show', [
            'client' => $client
        ]);
    }
}
