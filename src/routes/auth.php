<?php
use App\Controllers\AuthController;
use App\Config\ResponseHTTP;

// Capturar datos de la petición
$method  = strtolower($_SERVER['REQUEST_METHOD']);
$route   = $_GET['route'];
$params  = explode('/', $route);
$data    = json_decode(file_get_contents("php://input"), true) ?? [];
$headers = function_exists('getallheaders') ? getallheaders() : (
    isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])
        ? ['Authorization' => $_SERVER['REDIRECT_HTTP_AUTHORIZATION']]
        : (isset($_SERVER['HTTP_AUTHORIZATION'])
            ? ['Authorization' => $_SERVER['HTTP_AUTHORIZATION']]
            : [])
);

// Instanciar controlador y llamar los métodos en secuencia
$app = new AuthController($method, $route, $params, $data, $headers);
$app->loginEmpleado('auth');
$app->loginCliente('auth');
$app->recuperarContrasena('auth');
$app->resetearContrasena('auth');
$app->recuperarEmpleado('auth');
$app->resetearEmpleado('auth');

// Si ninguna ruta coincidió
echo json_encode(ResponseHTTP::status404("Ruta de autenticación no encontrada."));
