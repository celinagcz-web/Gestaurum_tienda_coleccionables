<?php
use App\Controllers\DialogoController;
use App\Config\ResponseHTTP;

$method  = strtolower($_SERVER['REQUEST_METHOD']);
$route   = $_GET['route'];
$params  = explode('/', $route);

$app = new DialogoController($method, $route, $params);
$app->obtenerDialogos('dialogos');

echo json_encode(ResponseHTTP::status404("Ruta de diálogos no encontrada."));
