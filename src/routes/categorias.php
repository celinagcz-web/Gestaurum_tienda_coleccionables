<?php
use App\Controllers\CategoriaController;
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

$app = new CategoriaController($method, $route, $params, $data, $headers);
$app->listarAdmin('categorias');
$app->crear('categorias');
$app->editar('categorias');
$app->desactivar('categorias');
$app->reactivar('categorias');

echo json_encode(ResponseHTTP::status404("Ruta de categorías no encontrada."));
