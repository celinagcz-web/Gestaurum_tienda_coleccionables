<?php
namespace App\Controllers;

use App\Config\ResponseHTTP;
use App\Config\Security;
use App\Models\VentaModel;

/**
 * VentaController — Gestión del reporte de ventas general.
 * Rutas:
 *   GET ventas → listarGeneral()
 *       Query params opcionales: fecha_ini, fecha_fin, id_cliente, id_empleado
 */
class VentaController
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
        return Security::getDataJwt();
    }

    /**
     * listarGeneral($endpoint) — GET ventas
     * Retorna el historial general de ventas con filtros opcionales.
     * Requiere JWT (cualquier rol).
     */
    final public function listarGeneral($endpoint)
    {
        if (self::$method == 'get' && $endpoint == self::$params[0] && empty(self::$params[1])) {
            $jwt = self::validarToken();

            // Filtros opcionales desde query string
            $fecha_ini   = $_GET['fecha_ini']   ?? null;
            $fecha_fin   = $_GET['fecha_fin']   ?? null;
            $id_cliente  = $_GET['id_cliente']  ?? null;
            $id_empleado = $_GET['id_empleado'] ?? null;

            // Si es un cliente (rol 0), forzar que solo vea sus propias compras
            if (isset($jwt['id_rol']) && (int)$jwt['id_rol'] === 0) {
                $id_cliente = $jwt['id'];
                $id_empleado = null; // Un cliente no filtra por empleado
            }

            $ventas = VentaModel::listarGeneral($fecha_ini, $fecha_fin, $id_cliente, $id_empleado);
            echo json_encode(ResponseHTTP::status200($ventas));
            exit;
        }
    }

    /**
     * checkout($endpoint) — POST ventas/checkout
     * Solo administradores o empleados.
     */
    final public function checkout($endpoint)
    {
        if (self::$method == 'post' && $endpoint == self::$params[0]
            && isset(self::$params[1]) && self::$params[1] == 'checkout') {

            $jwt = self::validarToken();
            // Solo empleados (roles 1, 2)
            if ((int)$jwt['id_rol'] === 0) {
                echo json_encode(ResponseHTTP::status401('Solo los empleados pueden procesar ventas.'));
                exit;
            }

            $id_empleado = (int)$jwt['id'];
            
            if (empty(self::$data['id_cliente']) || empty(self::$data['id_metodo'])) {
                echo json_encode(ResponseHTTP::status400('ID del cliente y método de pago son obligatorios.'));
                exit;
            }

            $id_cliente = (int)self::$data['id_cliente'];
            $id_metodo  = (int)self::$data['id_metodo'];
            $referencia = self::$data['referencia_pago'] ?? '';

            $res = VentaModel::checkout($id_cliente, $id_empleado, $id_metodo, $referencia);
            if (isset($res['status']) && $res['status'] === 'OK') {
                $folio = $res['folio'] ?? 'N/A';
                \App\Config\Logger::write('Generó venta ' . $folio, $jwt['correo'] ?? 'Admin');
            }
            echo json_encode($res);
            exit;
        }
    }

    /**
     * detalle($endpoint) — GET ventas/{id}/detalle
     */
    final public function detalle($endpoint)
    {
        if (self::$method == 'get' && $endpoint == self::$params[0] && isset(self::$params[1]) && is_numeric(self::$params[1]) && isset(self::$params[2]) && self::$params[2] == 'detalle') {
            $jwt = self::validarToken();
            $id_venta = (int)self::$params[1];
            
            // Si es un cliente, solo puede ver sus propios detalles. Si es admin/empleado, puede ver cualquiera.
            // Pero VentaModel::obtenerDetalle requiere id_cliente. 
            // Para admin/empleado (rol 1, 2) pasaremos 0 o anularemos esa validación?
            // sp_detalle_venta tiene: WHERE vd.id_venta = p_id_venta AND v.id_cliente = p_id_cliente;
            // Entonces, necesitamos pasar el id_cliente asociado a la venta.
            // Por simplicidad, si es cliente pasamos su ID.
            $id_cliente = (int)$jwt['id'];
            
            // Si es admin/empleado, debemos saltarnos la restricción de id_cliente.
            // Para eso, necesitamos saber el id_cliente de la venta.
            if ((int)$jwt['id_rol'] > 0) {
                // Como sp_detalle_venta pide p_id_cliente, esto es problemático si no lo tenemos.
                // En su lugar, usaremos listarGeneral para obtener la venta y extraer el id_cliente.
                $ventas = VentaModel::listarGeneral(null, null, null, null);
                foreach ($ventas as $v) {
                    if ($v['id_venta'] == $id_venta) {
                        $id_cliente = $v['id_cliente'];
                        break;
                    }
                }
            }

            $detalle = VentaModel::obtenerDetalle($id_venta, $id_cliente);
            echo json_encode(ResponseHTTP::status200($detalle));
            exit;
        }
    }
}
