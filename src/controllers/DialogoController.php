<?php
namespace App\Controllers;

use App\Config\ResponseHTTP;
use App\Models\DialogoModel;

/**
 * DialogoController — Maneja la internacionalización
 * Rutas:
 *   GET dialogos/{idioma} → obtenerDialogos()
 */
class DialogoController
{
    private static $method;
    private static $route;
    private static $params;

    public function __construct($method, $route, $params)
    {
        self::$method  = $method;
        self::$route   = $route;
        self::$params  = $params;
    }

    /**
     * obtenerDialogos($endpoint) — GET dialogos/{idioma}
     */
    final public function obtenerDialogos($endpoint)
    {
        if (self::$method == 'get' && $endpoint == self::$params[0] && isset(self::$params[1])) {
            $codigo_idioma = self::$params[1];

            if (empty($codigo_idioma) || strlen($codigo_idioma) !== 2) {
                echo json_encode(ResponseHTTP::status400('Código de idioma inválido.'));
                exit;
            }

            echo json_encode(DialogoModel::obtenerDialogos($codigo_idioma));
            exit;
        }
    }
}
