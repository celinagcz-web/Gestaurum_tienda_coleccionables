<?php
namespace App\Controllers;

use App\Config\ResponseHTTP;
use App\Config\Security;
use App\Models\ArticuloModel;

/**
 * ArticuloController — CRUD de artículos con subida de imagen.
 * Rutas:
 *   GET    articulos                 → listarAdmin()
 *   POST   articulos                 → crear()  (multipart/form-data si hay foto)
 *   PUT    articulos/{id}            → editar()
 *   PATCH  articulos/{id}/desactivar → desactivar()
 *   PATCH  articulos/{id}/reactivar  → reactivar()
 */
class ArticuloController
{
    private static $method;
    private static $route;
    private static $params;
    private static $data;
    private static $headers;

    private static $validar_numero  = '/^[0-9]+$/';
    private static $ext_permitidas  = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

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
     * Procesa la subida de imagen y retorna la ruta relativa.
     * Retorna null si no hay archivo o la subida falla.
     */
    private static function procesarImagen()
    {
        if (!isset($_FILES['foto']) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        $file     = $_FILES['foto'];
        $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, self::$ext_permitidas)) {
            die(json_encode(ResponseHTTP::status400('Tipo de imagen no permitido. Use: jpg, jpeg, png, webp o gif.')));
        }

        if ($file['size'] > 5 * 1024 * 1024) { // 5 MB máximo
            die(json_encode(ResponseHTTP::status400('La imagen no debe superar los 5 MB.')));
        }

        $nombre_archivo = uniqid('art_') . '.' . $ext;
        $destino        = dirname(__DIR__, 2) . '/assets/img/' . $nombre_archivo;

        if (!move_uploaded_file($file['tmp_name'], $destino)) {
            die(json_encode(ResponseHTTP::status500()));
        }

        return 'assets/img/' . $nombre_archivo;
    }

    /**
     * listarAdmin($endpoint) — GET articulos
     */
    final public function listarAdmin($endpoint)
    {
        if (self::$method == 'get' && $endpoint == self::$params[0] && !isset(self::$params[1])) {
            // self::validarToken(); // Se omite para que el catálogo público pueda cargar sin sesión
            $res = ArticuloModel::listarAdmin();
            echo json_encode(ResponseHTTP::status200($res));
            exit;
        }
    }

    /**
     * crear($endpoint) — POST articulos
     * Acepta multipart/form-data (con foto) o JSON (sin foto).
     * Campos: nombre, descripcion, precio, stock, cats[] (hasta 3 IDs)
     */
    final public function crear($endpoint)
    {
        if (self::$method == 'post' && $endpoint == self::$params[0] && !isset(self::$params[1])) {
            $jwt = self::soloAdmin();

            // Leer desde $_POST (multipart) o desde $data (JSON)
            $nombre      = trim(self::$data['nombre']      ?? $_POST['nombre']      ?? '');
            $descripcion = trim(self::$data['descripcion'] ?? $_POST['descripcion'] ?? '');
            $precio      = self::$data['precio']           ?? $_POST['precio']      ?? '';
            $stock       = self::$data['stock']            ?? $_POST['stock']       ?? '';

            if (empty($nombre) || $precio === '' || $stock === '') {
                echo json_encode(ResponseHTTP::status400('Nombre, precio y stock son requeridos.'));
                exit;
            }
            if (!is_numeric($precio) || (float)$precio <= 0) {
                echo json_encode(ResponseHTTP::status400('El precio debe ser un número mayor a 0.'));
                exit;
            }
            if (!is_numeric($stock) || (int)$stock < 0) {
                echo json_encode(ResponseHTTP::status400('El stock debe ser un número entero no negativo.'));
                exit;
            }
            if (strlen($nombre) > 150) {
                echo json_encode(ResponseHTTP::status400('El nombre no puede superar 150 caracteres.'));
                exit;
            }

            // Procesar imagen si se envió
            $foto_url = self::procesarImagen();

            // Si no hay foto nueva, usar la URL enviada en el campo de texto
            if ($foto_url === null) {
                $foto_url = trim(self::$data['foto_url'] ?? $_POST['foto_url'] ?? '') ?: null;
            }

            $datos = [
                'nombre'      => $nombre,
                'descripcion' => $descripcion ?: null,
                'precio'      => (float)$precio,
                'stock'       => (int)$stock,
                'foto_url'    => $foto_url
            ];

            $id_articulo = ArticuloModel::crear($datos);

            if (!$id_articulo) {
                echo json_encode(ResponseHTTP::status500());
                exit;
            }

            // Asignar categorías si se enviaron
            $cats = self::$data['cats'] ?? $_POST['cats'] ?? [];
            if (!empty($cats) && is_array($cats)) {
                ArticuloModel::asignarCategorias($id_articulo, $cats);
            }

            \App\Config\Logger::write('Creó artículo ' . $nombre, $jwt['correo'] ?? 'Admin');

            echo json_encode(ResponseHTTP::status201(['message' => 'Artículo creado exitosamente!', 'id_articulo' => $id_articulo]));
            exit;
        }
    }

    /**
     * editar($endpoint) — POST/PUT articulos/{id}
     */
    final public function editar($endpoint)
    {
        if ((self::$method == 'put' || self::$method == 'post') && $endpoint == self::$params[0] && isset(self::$params[1])) {
            self::soloAdmin();

            $id = self::$params[1] ?? '';
            if (empty($id) || !preg_match(self::$validar_numero, $id)) {
                echo json_encode(ResponseHTTP::status400('ID de artículo inválido.'));
                exit;
            }

            $nombre      = trim(self::$data['nombre']      ?? $_POST['nombre']      ?? '');
            $descripcion = trim(self::$data['descripcion'] ?? $_POST['descripcion'] ?? '');
            $precio      = self::$data['precio']           ?? $_POST['precio']      ?? '';
            $stock       = self::$data['stock']            ?? $_POST['stock']       ?? '';
            $foto_url    = trim(self::$data['foto_url']    ?? $_POST['foto_url']    ?? '');

            if (empty($nombre) || $precio === '' || $stock === '') {
                echo json_encode(ResponseHTTP::status400('Nombre, precio y stock son requeridos.'));
                exit;
            }
            if (!is_numeric($precio) || (float)$precio <= 0) {
                echo json_encode(ResponseHTTP::status400('El precio debe ser un número mayor a 0.'));
                exit;
            }
            if (!is_numeric($stock) || (int)$stock < 0) {
                echo json_encode(ResponseHTTP::status400('El stock debe ser un número entero no negativo.'));
                exit;
            }

            // Procesar nueva imagen si se subió
            $nueva_foto = self::procesarImagen();
            if ($nueva_foto !== null) {
                $foto_url = $nueva_foto;
            }

            $datos = [
                'nombre'      => $nombre,
                'descripcion' => $descripcion ?: null,
                'precio'      => (float)$precio,
                'stock'       => (int)$stock,
                'foto_url'    => $foto_url ?: null
            ];

            ArticuloModel::editar($id, $datos);

            // Actualizar categorías si se enviaron
            $cats = self::$data['cats'] ?? $_POST['cats'] ?? [];
            if (!empty($cats) && is_array($cats)) {
                ArticuloModel::asignarCategorias($id, $cats);
            }

            echo json_encode(ResponseHTTP::status200('Artículo actualizado exitosamente!'));
            exit;
        }
    }

    /**
     * desactivar($endpoint) — PATCH articulos/{id}/desactivar
     */
    final public function desactivar($endpoint)
    {
        if (self::$method == 'patch' && $endpoint == self::$params[0]
            && isset(self::$params[1]) && isset(self::$params[2]) && self::$params[2] == 'desactivar') {

            self::soloAdmin();
            $id = self::$params[1] ?? '';

            if (empty($id) || !preg_match(self::$validar_numero, $id)) {
                echo json_encode(ResponseHTTP::status400('ID de artículo inválido.'));
                exit;
            }

            echo json_encode(ArticuloModel::desactivar($id));
            exit;
        }
    }

    /**
     * reactivar($endpoint) — PATCH articulos/{id}/reactivar
     */
    final public function reactivar($endpoint)
    {
        if (self::$method == 'patch' && $endpoint == self::$params[0]
            && isset(self::$params[1]) && isset(self::$params[2]) && self::$params[2] == 'reactivar') {

            self::soloAdmin();
            $id = self::$params[1] ?? '';

            if (empty($id) || !preg_match(self::$validar_numero, $id)) {
                echo json_encode(ResponseHTTP::status400('ID de artículo inválido.'));
                exit;
            }

            echo json_encode(ArticuloModel::reactivar($id));
            exit;
        }
    }
}
