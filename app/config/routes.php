<?php

use app\controllers\ApiExampleController;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;
use app\controllers\ClientController;
use app\controllers\AuthController;
use app\middlewares\AuthMiddleware;
use app\controllers\ProductController;
use app\controllers\CommandeController;
use app\controllers\DevisController;
use app\controllers\TableauDeBordController;
use app\controllers\SecuriteCompteController;
use app\controllers\AuditController;
/** 
 * @var Router $router 
 * @var Engine $app
 */

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function (Router $router) use ($app) {



	$router->get('/inscription', [AuthController::class, 'showRegister']);
	$router->post('/inscription', [AuthController::class, 'register']);
	$router->get('/connexion', [AuthController::class, 'showLogin']);
	$router->post('/connexion', [AuthController::class, 'login']);
    $router->get('/mot-de-passe/oublie', [SecuriteCompteController::class, 'motDePasseOublie']);
    $router->post('/mot-de-passe/oublie', [SecuriteCompteController::class, 'demanderReinitialisation']);
    $router->get('/mot-de-passe/reinitialiser', [SecuriteCompteController::class, 'formulaireReinitialisation']);
    $router->post('/mot-de-passe/reinitialiser', [SecuriteCompteController::class, 'reinitialiserMotDePasse']);
    $router->get('/verification/renvoyer', [SecuriteCompteController::class, 'formulaireRenvoiVerification']);
    $router->post('/verification/renvoyer', [SecuriteCompteController::class, 'renvoyerVerification']);
    $router->get('/verification/confirmer', [SecuriteCompteController::class, 'confirmerVerification']);
    $router->group('/admin', function (Router $router) {
        $router->get('/journal', [AuditController::class, 'index']);
    }, [new AuthMiddleware(['administrateur'])]);
	$router->group('', function (Router $router) {
		$router->post('/deconnexion', [AuthController::class, 'logout']);
	}, [new AuthMiddleware()]);
	$router->group('', function (Router $router) {
		$router->get('/tableau-de-bord', [TableauDeBordController::class, 'index']);
	}, [new AuthMiddleware(['gestionnaire', 'administrateur'])]);
	$router->group('', function (Router $router) {
		$router->get('/profil', [\app\controllers\ProfilController::class, 'show']);
		$router->post('/profil', [\app\controllers\ProfilController::class, 'update']);
		$router->post('/profil/mot-de-passe', [\app\controllers\ProfilController::class, 'changerMotDePasse']);
	}, [new AuthMiddleware()]);
	$router->group('/commandes', function (Router $router) {
		$router->get('/', [CommandeController::class, 'index']);
		$router->group('/panier', function (Router $router) {
			$router->post('/ajouter', [CommandeController::class, 'ajouterAuPanier']);
			$router->post('/modifier', [CommandeController::class, 'modifierPanier']);
			$router->post('/valider', [CommandeController::class, 'validerPanier']);
		}, [new AuthMiddleware(['client'])]);
		$router->get('/@id:[0-9]+', [CommandeController::class, 'show']);
		$router->group('', function (Router $router) {
			$router->get('/create', [CommandeController::class, 'create']);
			$router->post('/', [CommandeController::class, 'store']);
			$router->post('/@id:[0-9]+/lignes', [CommandeController::class, 'updateLines']);
			$router->post('/@id:[0-9]+/statut', [CommandeController::class, 'changerStatut']);
		}, [new AuthMiddleware(['gestionnaire'])]);
	}, [new AuthMiddleware(['client', 'gestionnaire', 'administrateur'])]);
	$router->group('/devis', function (Router $router) {
		$router->get('/', [DevisController::class, 'index']);
		$router->get('/@id:[0-9]+', [DevisController::class, 'show']);
		$router->group('', function (Router $router) {
			$router->get('/create', [DevisController::class, 'create']);
			$router->post('/', [DevisController::class, 'store']);
			$router->post('/@id:[0-9]+/decision', [DevisController::class, 'decider']);
		}, [new AuthMiddleware(['client'])]);
		$router->group('', function (Router $router) {
			$router->post('/@id:[0-9]+/preparer', [DevisController::class, 'preparer']);
		}, [new AuthMiddleware(['gestionnaire'])]);
	}, [new AuthMiddleware(['client', 'gestionnaire', 'administrateur'])]);

	$router->group('/clients', function (Router $router) {
		// Les routes statiques et d'édition précèdent la route avec identifiant.
		$router->group('', function (Router $router) {
			$router->get('/create', [ClientController::class, 'create']);
			$router->post('/', [ClientController::class, 'store']);
			$router->get('/@id:[0-9]+/edit', [ClientController::class, 'edit']);
			$router->post('/@id:[0-9]+/update', [ClientController::class, 'update']);
			$router->post('/@id:[0-9]+/delete', [ClientController::class, 'destroy']);
		}, [new AuthMiddleware(['gestionnaire'])]);
		$router->group('', function (Router $router) {
			$router->get('/supprimes', [ClientController::class, 'supprimes']);
			$router->post('/@id:[0-9]+/force-delete', [ClientController::class, 'forceDelete']);
		}, [new AuthMiddleware(['administrateur'])]);
		$router->group('', function (Router $router) {
			$router->get('/', [ClientController::class, 'index']);
		}, [new AuthMiddleware(['gestionnaire', 'administrateur'])]);
		$router->group('', function (Router $router) {
			$router->get('/@id:[0-9]+', [ClientController::class, 'show']);
		}, [new AuthMiddleware(['client', 'gestionnaire', 'administrateur'])]);
	});
	$router->group('/products', function (Router $router) {

		$router->group('', function (Router $router) {
			$router->get('/supprimes', [ProductController::class, 'supprimes']);
			$router->post('/@id:[0-9]+/force-delete', [ProductController::class, 'forceDelete']);
		}, [new AuthMiddleware(['administrateur'])]);

		// Lecture publique : visiteurs et utilisateurs connectés
		$router->get('/', [ProductController::class, 'index']);


		// Détail public
		$router->get('/@id:[0-9]+', [ProductController::class, 'show']);



		
		$router->group('', function (Router $router) {
        $router->get('/create', [ProductController::class, 'create']);
        $router->post('/', [ProductController::class, 'store']);
        $router->post('/@id:[0-9]+/delete', [ProductController::class, 'delete']);

        $router->get('/@id:[0-9]+/edit', [ProductController::class, 'edit']);
        $router->post('/@id:[0-9]+/update', [ProductController::class, 'update']);
    }, [new AuthMiddleware(['gestionnaire'])]);

	});
	$router->get('/', function () use ($app) {
		$role = $_SESSION['utilisateur']['role'] ?? null;
		$url = in_array($role, ['gestionnaire', 'administrateur'], true)
			? '/tableau-de-bord'
			: '/products';
		Flight::redirect($url, 302);
	});

	$router->get('/hello-world/@name', function ($name) {
		echo '<h1>Hello world! Oh hey ' . $name . '!</h1>';
	});

	$router->group('/api', function () use ($router) {
		$router->get('/users', [ApiExampleController::class, 'getUsers']);
		$router->get('/users/@id:[0-9]', [ApiExampleController::class, 'getUser']);
		$router->post('/users/@id:[0-9]', [ApiExampleController::class, 'updateUser']);
	}, [new AuthMiddleware(['administrateur'])]);

}, [SecurityHeadersMiddleware::class]);
