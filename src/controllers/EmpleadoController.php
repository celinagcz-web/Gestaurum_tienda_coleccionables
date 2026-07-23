<?php
namespace App\Controllers;

use App\Config\ResponseHTTP;
use App\Config\Security;
use App\Models\EmpleadoModel;

/**
 * EmpleadoController — CRUD completo de empleados.
 * Rutas:
 *   GET    empleados                    → listar()
 *   POST   empleados                    → crear()
 *   PUT    empleados/{id}               → editar()
 *   PATCH  empleados/{id}/desactivar    → desactivar()
 *   PATCH  empleados/{id}/reactivar     → reactivar()
 *
 * Todos los métodos (excepto listar) requieren JWT y rol Administrador (id_rol = 1).
 */
class EmpleadoController
{
    private static $method;
    private static $route;
    private static $params;
    private static $data;
    private static $headers;

    // Regex reutilizadas (mismo estilo que UserController)
    private static $validar_texto  = '/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/';
    private static $validar_numero = '/^[0-9]+$/';
    private static $validar_rol    = '/^[1-2]{1}$/';

    public function __construct($method, $route, $params, $data, $headers)
    {
        self::$method  = $method;
        self::$route   = $route;
        self::$params  = $params;
        self::$data    = $data;
        self::$headers = $headers;
    }

    /**
     * Valida el JWT y retorna la data decodificada.
     * Termina ejecución si el token es inválido.
     */
    private static function validarToken()
    {
        Security::validateTokenJwt(null, Security::secretKey());
        return Security::getDataJwt();
    }

    /**
     * Verifica que el usuario autenticado sea Administrador (id_rol = 1).
     */
    private static function soloAdmin()
    {
        $jwt = self::validarToken();
        if ((int)$jwt['id_rol'] !== 1) {
            die(json_encode(ResponseHTTP::status401('No tienes permisos para realizar esta acción.')));
        }
        return $jwt;
    }

    /**
     * listar($endpoint) — GET empleados
     * Devuelve todos los empleados. Requiere JWT (cualquier rol).
     */
    final public function listar($endpoint)
    {
        if (self::$method == 'get' && $endpoint == self::$params[0] && !isset(self::$params[1])) {
            self::validarToken();
            $id_rol = $_GET['id_rol'] ?? null; // Filtro opcional por rol
            $res    = EmpleadoModel::listar($id_rol);
            echo json_encode(ResponseHTTP::status200($res));
            exit;
        }
    }

    /**
     * crear($endpoint) — POST empleados
     * Crea un nuevo empleado. Solo Administrador.
     */
    final public function crear($endpoint)
    {
        if (self::$method == 'post' && $endpoint == self::$params[0]) {
            $jwt = self::soloAdmin();

            $nombre    = trim(self::$data['nombre']    ?? '');
            $apellido  = trim(self::$data['apellido']  ?? '');
            $correo    = trim(strtolower(self::$data['correo'] ?? ''));
            $contrasena = trim(self::$data['contrasena'] ?? '');
            $id_rol    = trim(self::$data['id_rol']    ?? '');

            // Validar campos obligatorios
            if (empty($nombre) || empty($apellido) || empty($correo) || empty($contrasena) || empty($id_rol)) {
                echo json_encode(ResponseHTTP::status400('Todos los campos son requeridos.'));
                exit;
            }
            if (!preg_match(self::$validar_texto, $nombre)) {
                echo json_encode(ResponseHTTP::status400('El nombre solo debe contener letras.'));
                exit;
            }
            if (!preg_match(self::$validar_texto, $apellido)) {
                echo json_encode(ResponseHTTP::status400('El apellido solo debe contener letras.'));
                exit;
            }
            if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(ResponseHTTP::status400('El correo no tiene un formato válido.'));
                exit;
            }
            if (strlen($contrasena) < 8) {
                echo json_encode(ResponseHTTP::status400('La contraseña debe tener al menos 8 caracteres.'));
                exit;
            }
            if (!preg_match(self::$validar_rol, $id_rol)) {
                echo json_encode(ResponseHTTP::status400('El rol debe ser 1 (Administrador) o 2 (Empleado).'));
                exit;
            }

            new EmpleadoModel(self::$data);
            $res = EmpleadoModel::crear();
            if (isset($res['status']) && $res['status'] === 'OK') {
                \App\Config\Logger::write('Creó empleado ' . $correo, $jwt['correo'] ?? 'Admin');
            }
            echo json_encode($res);
            exit;
        }
    }

    /**
     * editar($endpoint) — PUT empleados/{id}
     * Actualiza datos de un empleado. Solo Administrador.
     */
    final public function editar($endpoint)
    {
        if (self::$method == 'put' && $endpoint == self::$params[0] && isset(self::$params[1])) {
            $jwt = self::soloAdmin();

            $id = self::$params[1] ?? '';
            if (empty($id) || !preg_match(self::$validar_numero, $id)) {
                echo json_encode(ResponseHTTP::status400('El ID del empleado debe ser un número válido.'));
                exit;
            }

            $nombre   = trim(self::$data['nombre']   ?? '');
            $apellido = trim(self::$data['apellido'] ?? '');
            $correo   = trim(strtolower(self::$data['correo'] ?? ''));
            $id_rol   = trim(self::$data['id_rol']   ?? '');
            
            $contrasena = trim(self::$data['contrasena'] ?? '');
            if (!empty($contrasena) && strlen($contrasena) < 8) {
                echo json_encode(ResponseHTTP::status400('La nueva contraseña debe tener al menos 8 caracteres.'));
                exit;
            }

            if (empty($nombre) || empty($apellido) || empty($correo) || empty($id_rol)) {
                echo json_encode(ResponseHTTP::status400('Nombre, apellido, correo y rol son requeridos.'));
                exit;
            }
            if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(ResponseHTTP::status400('El correo no tiene un formato válido.'));
                exit;
            }
            if (!preg_match(self::$validar_rol, $id_rol)) {
                echo json_encode(ResponseHTTP::status400('El rol debe ser 1 (Administrador) o 2 (Empleado).'));
                exit;
            }

            new EmpleadoModel(self::$data);
            $res = EmpleadoModel::editar($id);
            if (isset($res['status']) && $res['status'] === 'OK') {
                \App\Config\Logger::write('Editó empleado ID ' . $id, $jwt['correo'] ?? 'Admin');
            }
            echo json_encode($res);
            exit;
        }
    }

    /**
     * desactivar($endpoint) — PATCH empleados/{id}/desactivar
     * Desactiva un empleado. Solo Administrador.
     */
    final public function desactivar($endpoint)
    {
        if (self::$method == 'patch' && $endpoint == self::$params[0]
            && isset(self::$params[1]) && isset(self::$params[2]) && self::$params[2] == 'desactivar') {

            $jwt = self::soloAdmin();
            $id  = self::$params[1] ?? '';

            if (empty($id) || !preg_match(self::$validar_numero, $id)) {
                echo json_encode(ResponseHTTP::status400('ID de empleado inválido.'));
                exit;
            }

            // Prevenir que el admin se desactive a sí mismo
            if ((int)$id === (int)$jwt['id']) {
                echo json_encode(ResponseHTTP::status400('No puedes desactivar tu propia cuenta.'));
                exit;
            }

            $res = EmpleadoModel::desactivar($id);
            if (isset($res['status']) && $res['status'] === 'OK') {
                \App\Config\Logger::write('Desactivó empleado ID ' . $id, $jwt['correo'] ?? 'Admin');
            }
            echo json_encode($res);
            exit;
        }
    }

    /**
     * reactivar($endpoint) — PATCH empleados/{id}/reactivar
     * Reactiva un empleado. Solo Administrador.
     */
    final public function reactivar($endpoint)
    {
        if (self::$method == 'patch' && $endpoint == self::$params[0]
            && isset(self::$params[1]) && isset(self::$params[2]) && self::$params[2] == 'reactivar') {

            self::soloAdmin();
            $id = self::$params[1] ?? '';

            if (empty($id) || !preg_match(self::$validar_numero, $id)) {
                echo json_encode(ResponseHTTP::status400('ID de empleado inválido.'));
                exit;
            }

            echo json_encode(EmpleadoModel::reactivar($id));
            exit;
        }
    }
}
