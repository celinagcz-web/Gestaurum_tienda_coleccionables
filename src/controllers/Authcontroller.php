<?php
namespace App\Controllers;

use App\Config\ResponseHTTP;
use App\Config\Security;
use App\Models\EmpleadoModel;
use App\Models\ClienteModel;

/**
 * AuthController — Maneja la autenticación de empleados y clientes.
 * Rutas:
 *   POST auth/login_empleado  → loginEmpleado()
 *   POST auth/login_cliente   → loginCliente()
 */
class AuthController
{
    private static $method;
    private static $route;
    private static $params;
    private static $data;
    private static $headers;

    // Regex de validación
    private static $validar_email = '/^[^\s@]+@[^\s@]+\.[^\s@]+$/';

    public function __construct($method, $route, $params, $data, $headers)
    {
        self::$method  = $method;
        self::$route   = $route;
        self::$params  = $params;
        self::$data    = $data;
        self::$headers = $headers;
    }

    /**
     * loginEmpleado($endpoint)
     * POST auth/login_empleado
     * Body JSON: { "correo": "...", "contrasena": "..." }
     */
    final public function loginEmpleado($endpoint)
    {
        // Verificar método POST y que la ruta sea auth/login_empleado
        if (self::$method == 'post' && $endpoint == self::$params[0] && isset(self::$params[1]) && self::$params[1] == 'login_empleado') {

            $correo    = trim(strtolower(self::$data['correo']    ?? ''));
            $contrasena = trim(self::$data['contrasena'] ?? '');

            // Validar campos vacíos
            if (empty($correo) || empty($contrasena)) {
                echo json_encode(ResponseHTTP::status400('Correo y contraseña son requeridos.'));
                exit;
            }

            // Validar formato de correo
            if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(ResponseHTTP::status400('El correo no tiene un formato válido.'));
                exit;
            }

            // Pasar datos al modelo y llamar login
            new EmpleadoModel(['correo' => $correo, 'contrasena' => $contrasena]);
            EmpleadoModel::setCorreo($correo);
            EmpleadoModel::setContrasena($contrasena);

            $resultado = EmpleadoModel::login();

            // Registrar en log si es error
            if (isset($resultado['status']) && $resultado['status'] === 'ERROR') {
                \App\Config\Logger::write('Intento de login fallido', $correo, $resultado['message'] ?? '');
                self::registrarLogFallido('empleado', $correo);
            } else if (isset($resultado['status']) && $resultado['status'] === 'OK') {
                \App\Config\Logger::write('Inicio de sesión exitoso', $correo, 'Panel administrativo');
            }

            echo json_encode($resultado);
            exit;
        }
    }

    /**
     * loginCliente($endpoint)
     * POST auth/login_cliente
     * Body JSON: { "correo": "...", "contrasena": "..." }
     */
    final public function loginCliente($endpoint)
    {
        if (self::$method == 'post' && $endpoint == self::$params[0] && isset(self::$params[1]) && self::$params[1] == 'login_cliente') {

            $correo     = trim(strtolower(self::$data['correo']    ?? ''));
            $contrasena = trim(self::$data['contrasena'] ?? '');

            if (empty($correo) || empty($contrasena)) {
                echo json_encode(ResponseHTTP::status400('Correo y contraseña son requeridos.'));
                exit;
            }

            if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(ResponseHTTP::status400('El correo no tiene un formato válido.'));
                exit;
            }

            new ClienteModel(['correo' => $correo, 'contrasena' => $contrasena]);
            ClienteModel::setCorreo($correo);
            ClienteModel::setContrasena($contrasena);

            $resultado = ClienteModel::login();

            if (isset($resultado['status']) && $resultado['status'] === 'ERROR') {
                self::registrarLogFallido('cliente', $correo);
            }

            echo json_encode($resultado);
            exit;
        }
    }

    /**
     * registrarLogFallido($tipo, $correo)
     * Escribe en Src/Logs/login_{tipo}_YYYY-MM-DD.txt
     */
    private static function registrarLogFallido($tipo, $correo)
    {
        $ip      = $_SERVER['REMOTE_ADDR'] ?? 'desconocida';
        $fecha   = date('Y-m-d H:i:s');
        $logsDir = dirname(__DIR__) . '/logs';
        
        // Crear el directorio si no existe
        if (!is_dir($logsDir)) {
            mkdir($logsDir, 0777, true);
        }
        
        $archivo = $logsDir . '/login_' . $tipo . '_' . date('Y-m-d') . '.txt';
        $linea   = "[{$fecha}] Intento fallido - correo: {$correo} - IP: {$ip}" . PHP_EOL;
        file_put_contents($archivo, $linea, FILE_APPEND | LOCK_EX);
    }

    /**
     * recuperarContrasena($endpoint) — POST auth/recuperar
     */
    final public function recuperarContrasena($endpoint)
    {
        if (self::$method == 'post' && $endpoint == self::$params[0] && isset(self::$params[1]) && self::$params[1] == 'recuperar') {

            $correo = trim(strtolower(self::$data['correo'] ?? ''));
            if (empty($correo) || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(ResponseHTTP::status400('Debe proporcionar un correo válido.'));
                exit;
            }

            echo json_encode(\App\Models\ClienteModel::generarTokenRecuperacion($correo));
            exit;
        }
    }

    /**
     * resetearContrasena($endpoint) — POST auth/resetear
     */
    final public function resetearContrasena($endpoint)
    {
        if (self::$method == 'post' && $endpoint == self::$params[0] && isset(self::$params[1]) && self::$params[1] == 'resetear') {

            $token = trim(self::$data['token'] ?? '');
            $nueva_contrasena = trim(self::$data['nueva_contrasena'] ?? '');

            if (empty($token) || empty($nueva_contrasena)) {
                echo json_encode(ResponseHTTP::status400('El token y la nueva contraseña son requeridos.'));
                exit;
            }
            if (strlen($nueva_contrasena) < 8) {
                echo json_encode(ResponseHTTP::status400('La nueva contraseña debe tener al menos 8 caracteres.'));
                exit;
            }

            echo json_encode(\App\Models\ClienteModel::validarTokenRecuperacion($token, $nueva_contrasena));
            exit;
        }
    }

    /**
     * recuperarEmpleado($endpoint) — POST auth/recuperar-empleado
     */
    final public function recuperarEmpleado($endpoint)
    {
        if (self::$method == 'post' && $endpoint == self::$params[0] && isset(self::$params[1]) && self::$params[1] == 'recuperar-empleado') {

            $correo = trim(strtolower(self::$data['correo'] ?? ''));
            if (empty($correo) || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(ResponseHTTP::status400('Debe proporcionar un correo válido.'));
                exit;
            }

            echo json_encode(\App\Models\EmpleadoModel::generarTokenRecuperacion($correo));
            exit;
        }
    }

    /**
     * resetearEmpleado($endpoint) — POST auth/resetear-empleado
     */
    final public function resetearEmpleado($endpoint)
    {
        if (self::$method == 'post' && $endpoint == self::$params[0] && isset(self::$params[1]) && self::$params[1] == 'resetear-empleado') {

            $token = trim(self::$data['token'] ?? '');
            $nueva_contrasena = trim(self::$data['nueva_contrasena'] ?? '');

            if (empty($token) || empty($nueva_contrasena)) {
                echo json_encode(ResponseHTTP::status400('El token y la nueva contraseña son requeridos.'));
                exit;
            }
            if (strlen($nueva_contrasena) < 8) {
                echo json_encode(ResponseHTTP::status400('La nueva contraseña debe tener al menos 8 caracteres.'));
                exit;
            }

            echo json_encode(\App\Models\EmpleadoModel::validarTokenRecuperacion($token, $nueva_contrasena));
            exit;
        }
    }
}
