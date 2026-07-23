<?php
use App\Controllers\CarritoController;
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

$carrito = new CarritoController($method, $route, $params, $data, $headers);

$carrito->obtenerCarrito('carrito');
$carrito->agregarAlCarrito('carrito');
$carrito->actualizarCantidad('carrito');
$carrito->eliminarDelCarrito('carrito');

echo json_encode(ResponseHTTP::status404("Ruta de carrito no encontrada."));
