<?php
use App\Controllers\ArticuloController;
use App\Config\ResponseHTTP;

$method  = strtolower($_SERVER['REQUEST_METHOD']);
$route   = $_GET['route'];
$params  = explode('/', $route);

// Para multipart/form-data (subida de imagen), los datos vienen en $_POST
// Para JSON, los datos vienen en php://input
$data    = !empty($_POST) ? $_POST : (json_decode(file_get_contents("php://input"), true) ?? []);
$headers = function_exists('getallheaders') ? getallheaders() : (
    isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])
        ? ['Authorization' => $_SERVER['REDIRECT_HTTP_AUTHORIZATION']]
        : (isset($_SERVER['HTTP_AUTHORIZATION'])
            ? ['Authorization' => $_SERVER['HTTP_AUTHORIZATION']]
            : [])
);

$app = new ArticuloController($method, $route, $params, $data, $headers);
$app->listarAdmin('articulos');
$app->crear('articulos');
$app->editar('articulos');
$app->desactivar('articulos');
$app->reactivar('articulos');

echo json_encode(ResponseHTTP::status404("Ruta de artículos no encontrada."));
