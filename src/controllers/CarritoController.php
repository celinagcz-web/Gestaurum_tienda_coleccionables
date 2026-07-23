<?php
namespace App\Controllers;

use App\Config\ResponseHTTP;
use App\Config\Security;
use App\Models\CarritoModel;

/**
 * CarritoController — Gestión del carrito de compras del cliente.
 * Rutas:
 *   GET /carrito
 *   POST /carrito
 *   PUT /carrito/{id_detalle}
 *   DELETE /carrito/{id_detalle}
 */
class CarritoController
{
    private static $method;
    private static $route;
    private static $params;
    private static $data;
    private static $headers;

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
        $jwt = Security::getDataJwt();
        // Solo clientes (rol 0) o empleados facturando en nombre de clientes pueden interactuar?
        // El SP asume p_id_cliente, así que necesitamos saber el id_cliente.
        return $jwt;
    }

    /**
     * obtenerCarrito($endpoint) — GET carrito
     */
    final public function obtenerCarrito($endpoint)
    {
        if (self::$method == 'get' && $endpoint == self::$params[0]) {
            $jwt = self::validarToken();
            $id_cliente = (int)$jwt['id'];
            
            // Si un empleado llama esto, el jwt id es de empleado, lo cual fallaría.
            // Pero el carrito público lo llama el cliente, así que el id será el id_cliente correcto.
            $carrito = CarritoModel::verCarrito($id_cliente);
            echo json_encode(ResponseHTTP::status200($carrito));
            exit;
        }
    }

    /**
     * agregarAlCarrito($endpoint) — POST carrito
     */
    final public function agregarAlCarrito($endpoint)
    {
        if (self::$method == 'post' && $endpoint == self::$params[0]) {
            $jwt = self::validarToken();
            $id_cliente = (int)$jwt['id'];
            
            if (empty(self::$data['id_articulo']) || empty(self::$data['cantidad'])) {
                echo json_encode(ResponseHTTP::status400('Faltan campos obligatorios.'));
                exit;
            }

            $id_articulo = (int)self::$data['id_articulo'];
            $cantidad    = (int)self::$data['cantidad'];

            $res = CarritoModel::agregar($id_cliente, $id_articulo, $cantidad);
            echo json_encode(ResponseHTTP::status201($res));
            exit;
        }
    }

    /**
     * actualizarCantidad($endpoint) — PUT carrito/{id_detalle}
     */
    final public function actualizarCantidad($endpoint)
    {
        if (self::$method == 'put' && $endpoint == self::$params[0]) {
            self::validarToken();
            
            if (empty(self::$params[1])) {
                echo json_encode(ResponseHTTP::status400('ID de detalle requerido.'));
                exit;
            }
            if (!isset(self::$data['cantidad'])) {
                echo json_encode(ResponseHTTP::status400('Cantidad requerida.'));
                exit;
            }

            $id_detalle = (int)self::$params[1];
            $cantidad   = (int)self::$data['cantidad'];

            $res = CarritoModel::actualizarCantidad($id_detalle, $cantidad);
            echo json_encode(ResponseHTTP::status200($res));
            exit;
        }
    }

    /**
     * eliminarDelCarrito($endpoint) — DELETE carrito/{id_detalle}
     */
    final public function eliminarDelCarrito($endpoint)
    {
        if (self::$method == 'delete' && $endpoint == self::$params[0]) {
            $jwt = self::validarToken();
            $id_cliente = (int)$jwt['id'];

            if (empty(self::$params[1])) {
                echo json_encode(ResponseHTTP::status400('ID de detalle requerido.'));
                exit;
            }

            $id_detalle = (int)self::$params[1];
            
            $res = CarritoModel::eliminar($id_detalle, $id_cliente);
            echo json_encode(ResponseHTTP::status200($res));
            exit;
        }
    }
}
