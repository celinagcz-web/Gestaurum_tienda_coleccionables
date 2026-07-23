<?php
use App\Controllers\ClienteController;
use App\Config\ResponseHTTP;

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

$app = new ClienteController($method, $route, $params, $data, $headers);
$app->registrar('clientes');
$app->listarAdmin('clientes');
$app->cambiarEstado('clientes');
$app->editarPerfil('clientes');
$app->buscarMembresia('clientes');

echo json_encode(ResponseHTTP::status404("Ruta de clientes no encontrada."));
