<?php

use app\controllers\ApiExampleController;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;
use app\controllers\ClientController;
use app\controllers\AuthController;
use app\middlewares\AuthMiddleware;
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
	$router->group('', function (Router $router) {
		$router->post('/deconnexion', [AuthController::class, 'logout']);
	}, [new AuthMiddleware()]);

	$router->group('/clients', function (Router $router) {
		// La route create doit précéder le paramètre numérique.
		$router->group('', function (Router $router) {
			$router->get('/create', [ClientController::class, 'create']);
		}, [new AuthMiddleware(['gestionnaire'])]);
		$router->group('', function (Router $router) {
			$router->post('/', [ClientController::class, 'store']);
		}, [new AuthMiddleware(['gestionnaire'])]);
		$router->group('', function (Router $router) {
			$router->get('/', [ClientController::class, 'index']);
		}, [new AuthMiddleware(['gestionnaire', 'administrateur'])]);
		$router->group('', function (Router $router) {
			$router->get('/@id:[0-9]+', [ClientController::class, 'show']);
		}, [new AuthMiddleware(['client', 'gestionnaire', 'administrateur'])]);
	});
	$router->get('/', function () use ($app) {
		$app->render('welcome', ['message' => 'Niova !You are gonna do great things!']);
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
