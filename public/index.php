<?php
// =====================================================================
// GESTAURUM API — Router Central
// =====================================================================

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Config\ErrorLogs;
use App\Config\ResponseHTTP;

// ---- Headers CORS ----
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=UTF-8');

// Responde a preflight requests (OPTIONS) de inmediato
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

ErrorLogs::activa_error_logs();

if (!isset($_GET['route'])) {
    echo json_encode(ResponseHTTP::status404("La ruta ingresada no existe!"));
    exit;
} else {
    $url = explode('/', $_GET['route']);

    // Rutas permitidas de GESTAURUM
    $lista = ['auth', 'empleados', 'categorias', 'articulos', 'dashboard', 'ventas', 'clientes', 'dialogos', 'carrito', 'logs'];

    // El archivo de ruta se busca en src/routes/{segmento}.php
    $file = dirname(__DIR__) . '/src/routes/' . $url[0] . '.php';

    if (!in_array($url[0], $lista)) {
        echo json_encode(ResponseHTTP::status404("La ruta '" . $url[0] . "' no existe!"));
        error_log("Ruta no encontrada: " . $_GET['route']);
        exit;
    } else {
        if (!file_exists($file) || !is_readable($file)) {
            echo json_encode(ResponseHTTP::status404("El recurso solicitado no existe o no se puede leer!"));
            error_log("Recurso no encontrado: " . $_GET['route']);
            exit;
        } else {
            require $file;
        }
        exit;
    }
}
?>