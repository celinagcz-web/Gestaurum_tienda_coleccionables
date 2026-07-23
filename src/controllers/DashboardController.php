<?php
namespace App\Controllers;

use App\Config\ResponseHTTP;
use App\Config\Security;
use App\Models\VentaModel;

/**
 * DashboardController — KPIs y estadísticas del dashboard.
 * Rutas:
 *   GET dashboard/kpis → obtenerKPIs()
 */
class DashboardController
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
     * obtenerKPIs($endpoint) — GET dashboard/kpis
     * Retorna los 6 bloques de estadísticas del sp_estadisticas.
     * Requiere JWT (cualquier rol).
     */
    final public function obtenerKPIs($endpoint)
    {
        if (self::$method == 'get' && $endpoint == self::$params[0]
            && isset(self::$params[1]) && self::$params[1] == 'kpis') {

            self::validarToken();

            // Filtros opcionales de fecha desde query params
            $fecha_ini = $_GET['fecha_ini'] ?? null;
            $fecha_fin = $_GET['fecha_fin'] ?? null;

            $kpis = VentaModel::obtenerEstadisticas($fecha_ini, $fecha_fin);
            echo json_encode(ResponseHTTP::status200($kpis));
            exit;
        }
    }
}
