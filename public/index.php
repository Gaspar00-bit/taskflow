<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../core/Router.php';

$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$baseUrl    = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
define('BASE_URL', $baseUrl === '' ? '' : $baseUrl);

$router = new Router();

/* ── AUTH ── */
$router->add('GET',  '/',          'AuthController', 'showLogin');
$router->add('POST', '/login',     'AuthController', 'login');
$router->add('POST', '/register',  'AuthController', 'register');
$router->add('GET',  '/logout',    'AuthController', 'logout');

/* ── APP ── */
$router->add('GET',  '/dashboard', 'TaskController', 'dashboard');

/* ── TASKS API ── */
$router->add('GET',  '/api/tasks',                  'TaskController', 'list');
$router->add('POST', '/api/tasks',                  'TaskController', 'create');
$router->add('POST', '/api/tasks/{id}',             'TaskController', 'update');
$router->add('POST', '/api/tasks/{id}/complete',    'TaskController', 'complete');
$router->add('POST', '/api/tasks/{id}/delete',      'TaskController', 'delete');
$router->add('GET',  '/api/tasks/{id}/files',       'TaskController', 'getFiles');
$router->add('POST', '/api/tasks/{id}/upload',      'TaskController', 'uploadFile');
$router->add('POST', '/api/files/{id}/delete',      'TaskController', 'deleteFile');
$router->add('GET',  '/files/{id}',                 'TaskController', 'serveFile');

$method = $_SERVER['REQUEST_METHOD'];
$uri    = $_SERVER['REQUEST_URI'];

$router->dispatch($method, $uri);
