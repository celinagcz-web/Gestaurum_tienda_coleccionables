<?php
namespace App\Controllers;

use App\Config\ResponseHTTP;
use App\Models\ClienteModel;
use App\Config\Security;

/**
 * ClienteController — Registro de clientes.
 * Rutas:
 *   POST clientes/registrar → registrar()
 */
class ClienteController
{
    private static $method;
    private static $route;
    private static $params;
    private static $data;
    private static $headers;

    private static $validar_texto = '/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/';

    public function __construct($method, $route, $params, $data, $headers)
    {
        self::$method  = $method;
        self::$route   = $route;
        self::$params  = $params;
        self::$data    = $data;
        self::$headers = $headers;
    }

    private static function validarToken()
    {
        Security::validateTokenJwt(null, Security::secretKey());
        return Security::getDataJwt();
    }

    private static function soloAdmin()
    {
        $jwt = self::validarToken();
        if ((int)$jwt['id_rol'] !== 1) {
            die(json_encode(ResponseHTTP::status401('No tienes permisos para realizar esta acción.')));
        }
        return $jwt;
    }

    /**
     * registrar($endpoint) — POST clientes/registrar
     */
    final public function registrar($endpoint)
    {
        if (self::$method == 'post' && $endpoint == self::$params[0]
            && isset(self::$params[1]) && self::$params[1] == 'registrar') {

            $nombre     = trim(self::$data['nombre']     ?? '');
            $apellido   = trim(self::$data['apellido']   ?? '');
            $correo     = trim(strtolower(self::$data['correo'] ?? ''));
            $contrasena = trim(self::$data['contrasena'] ?? '');
            $telefono   = trim(self::$data['telefono']   ?? '');

            if (empty($nombre) || empty($apellido) || empty($correo) || empty($contrasena)) {
                echo json_encode(ResponseHTTP::status400('Nombre, apellido, correo y contraseña son requeridos.'));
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

            new ClienteModel(self::$data);
            echo json_encode(ClienteModel::registrar());
            exit;
        }
    }

    /**
     * listarAdmin($endpoint) — GET clientes
     * Requiere token de admin/empleado
     */
    final public function listarAdmin($endpoint)
    {
        if (self::$method == 'get' && $endpoint == self::$params[0] && !isset(self::$params[1])) {
            self::validarToken();
            echo json_encode(ClienteModel::listarAdmin());
            exit;
        }
    }

    /**
     * cambiarEstado($endpoint) — PATCH clientes/{id}/estado
     * Body: {"estado": "activo" | "bloqueado"}
     */
    final public function cambiarEstado($endpoint)
    {
        if (self::$method == 'patch' && $endpoint == self::$params[0]
            && isset(self::$params[1]) && is_numeric(self::$params[1])
            && isset(self::$params[2]) && self::$params[2] == 'estado') {

            self::validarToken();
            self::soloAdmin();

            $id_cliente = self::$params[1];
            $nuevo_estado = self::$data['estado'] ?? '';

            if (!in_array($nuevo_estado, ['activo', 'inactivo', 'bloqueado'])) {
                echo json_encode(ResponseHTTP::status400('El estado debe ser activo, inactivo o bloqueado.'));
                exit;
            }

            echo json_encode(ClienteModel::cambiarEstado($id_cliente, $nuevo_estado));
            exit;
        }
    }
    /**
     * editarPerfil($endpoint) — PUT clientes/perfil
     * Requiere token de cliente
     */
    final public function editarPerfil($endpoint)
    {
        if (self::$method == 'put' && $endpoint == self::$params[0]
            && isset(self::$params[1]) && self::$params[1] == 'perfil') {

            $jwt = self::validarToken();
            if ((int)$jwt['id_rol'] !== 0) {
                echo json_encode(ResponseHTTP::status401('Solo los clientes pueden editar su perfil.'));
                exit;
            }

            $id_cliente = $jwt['id'];

            $nombre     = trim(self::$data['nombre']     ?? '');
            $apellido   = trim(self::$data['apellido']   ?? '');
            $telefono   = trim(self::$data['telefono']   ?? '');
            $contrasena = trim(self::$data['contrasena'] ?? '');

            if (empty($nombre) || empty($apellido)) {
                echo json_encode(ResponseHTTP::status400('El nombre y el apellido son obligatorios.'));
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
            if (!empty($contrasena) && strlen($contrasena) < 8) {
                echo json_encode(ResponseHTTP::status400('La nueva contraseña debe tener al menos 8 caracteres.'));
                exit;
            }

            new ClienteModel(self::$data);
            echo json_encode(ClienteModel::editarPerfil($id_cliente));
            exit;
        }
    }
    /**
     * buscarMembresia($endpoint) — GET clientes/buscar_membresia/{codigo}
     * Requiere token de admin o empleado.
     */
    final public function buscarMembresia($endpoint)
    {
        if (self::$method == 'get' && $endpoint == self::$params[0]
            && isset(self::$params[1]) && self::$params[1] == 'buscar_membresia'
            && isset(self::$params[2])) {

            $jwt = self::validarToken();
            // Solo empleados o admin (roles 1, 2)
            if ((int)$jwt['id_rol'] === 0) {
                echo json_encode(ResponseHTTP::status401('No tienes permisos para realizar esta acción.'));
                exit;
            }

            $codigo = trim(self::$params[2]);
            echo json_encode(ClienteModel::buscarPorMembresia($codigo));
            exit;
        }
    }
}
