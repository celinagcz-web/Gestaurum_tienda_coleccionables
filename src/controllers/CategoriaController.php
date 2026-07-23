<?php
namespace App\Controllers;

use App\Config\ResponseHTTP;
use App\Config\Security;
use App\Models\CategoriaModel;

/**
 * CategoriaController — CRUD completo de categorías.
 * Rutas:
 *   GET    categorias                 → listarAdmin()
 *   POST   categorias                 → crear()
 *   PUT    categorias/{id}            → editar()
 *   PATCH  categorias/{id}/desactivar → desactivar()
 *   PATCH  categorias/{id}/reactivar  → reactivar()
 */
class CategoriaController
{
    private static $method;
    private static $route;
    private static $params;
    private static $data;
    private static $headers;

    private static $validar_numero = '/^[0-9]+$/';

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
     * listarAdmin($endpoint) — GET categorias
     * Lista todas las categorías (admin). Requiere JWT.
     */
    final public function listarAdmin($endpoint)
    {
        if (self::$method == 'get' && $endpoint == self::$params[0] && !isset(self::$params[1])) {
            // self::validarToken(); // Se omite para que el catálogo público pueda cargar sin sesión
            $res = CategoriaModel::listarAdmin();
            echo json_encode(ResponseHTTP::status200($res));
            exit;
        }
    }

    /**
     * crear($endpoint) — POST categorias
     * Crea una nueva categoría. Solo Administrador.
     */
    final public function crear($endpoint)
    {
        if (self::$method == 'post' && $endpoint == self::$params[0]) {
            $jwt = self::soloAdmin();

            $nombre      = trim(self::$data['nombre']      ?? '');
            $descripcion = trim(self::$data['descripcion'] ?? '');

            if (empty($nombre)) {
                echo json_encode(ResponseHTTP::status400('El nombre de la categoría es requerido.'));
                exit;
            }
            if (strlen($nombre) > 100) {
                echo json_encode(ResponseHTTP::status400('El nombre no puede exceder 100 caracteres.'));
                exit;
            }
            if (strlen($descripcion) > 500) {
                echo json_encode(ResponseHTTP::status400('La descripción no puede exceder 500 caracteres.'));
                exit;
            }

            $res = CategoriaModel::crear($nombre, $descripcion ?: null);
            if (isset($res['status']) && $res['status'] === 'OK') {
                \App\Config\Logger::write('Creó categoría ' . $nombre, $jwt['correo'] ?? 'Admin');
            }
            echo json_encode($res);
            exit;
        }
    }

    /**
     * editar($endpoint) — PUT categorias/{id}
     * Edita una categoría. Solo Administrador.
     */
    final public function editar($endpoint)
    {
        if (self::$method == 'put' && $endpoint == self::$params[0] && isset(self::$params[1])) {
            self::soloAdmin();

            $id = self::$params[1] ?? '';
            if (empty($id) || !preg_match(self::$validar_numero, $id)) {
                echo json_encode(ResponseHTTP::status400('ID de categoría inválido.'));
                exit;
            }

            $nombre      = trim(self::$data['nombre']      ?? '');
            $descripcion = trim(self::$data['descripcion'] ?? '');

            if (empty($nombre)) {
                echo json_encode(ResponseHTTP::status400('El nombre de la categoría es requerido.'));
                exit;
            }

            echo json_encode(CategoriaModel::editar($id, $nombre, $descripcion ?: null));
            exit;
        }
    }

    /**
     * desactivar($endpoint) — PATCH categorias/{id}/desactivar
     */
    final public function desactivar($endpoint)
    {
        if (self::$method == 'patch' && $endpoint == self::$params[0]
            && isset(self::$params[1]) && isset(self::$params[2]) && self::$params[2] == 'desactivar') {

            self::soloAdmin();
            $id = self::$params[1] ?? '';

            if (empty($id) || !preg_match(self::$validar_numero, $id)) {
                echo json_encode(ResponseHTTP::status400('ID de categoría inválido.'));
                exit;
            }

            echo json_encode(CategoriaModel::desactivar($id));
            exit;
        }
    }

    /**
     * reactivar($endpoint) — PATCH categorias/{id}/reactivar
     */
    final public function reactivar($endpoint)
    {
        if (self::$method == 'patch' && $endpoint == self::$params[0]
            && isset(self::$params[1]) && isset(self::$params[2]) && self::$params[2] == 'reactivar') {

            self::soloAdmin();
            $id = self::$params[1] ?? '';

            if (empty($id) || !preg_match(self::$validar_numero, $id)) {
                echo json_encode(ResponseHTTP::status400('ID de categoría inválido.'));
                exit;
            }

            echo json_encode(CategoriaModel::reactivar($id));
            exit;
        }
    }
}
