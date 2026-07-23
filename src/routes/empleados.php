<?php
use App\Controllers\EmpleadoController;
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

$app = new EmpleadoController($method, $route, $params, $data, $headers);
$app->listar('empleados');
$app->crear('empleados');
$app->editar('empleados');
$app->desactivar('empleados');
$app->reactivar('empleados');

echo json_encode(ResponseHTTP::status404("Ruta de empleados no encontrada."));
