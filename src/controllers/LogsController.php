<?php
namespace App\Controllers;

use App\Config\ResponseHTTP;
use App\Config\Security;

class LogsController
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

    private static function soloAdmin()
    {
        $jwt = self::validarToken();
        if ((int)$jwt['id_rol'] !== 1) {
            die(json_encode(ResponseHTTP::status401('No tienes permisos para ver los logs.')));
        }
        return $jwt;
    }

    /**
     * leerLogs($endpoint) — GET logs
     */
    final public function leerLogs($endpoint)
    {
        if (self::$method == 'get' && $endpoint == self::$params[0] && !isset(self::$params[1])) {
            self::soloAdmin();

            $directorio = dirname(__DIR__) . '/logs';
            $archivos = glob($directorio . '/actividad_*.log');
            
            $logsParseados = [];

            if (!$archivos) {
                echo json_encode(ResponseHTTP::status404('No se encontraron archivos de bitácora.'));
                exit;
            }

            if ($archivos) {
                // Ordenar para leer el más reciente al final, o viceversa
                rsort($archivos); 
                
                foreach ($archivos as $archivo) {
                    $lineas = file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                    foreach ($lineas as $linea) {
                        // Formato: [$fecha] | Usuario: $usuario | Acción: $accion | Detalles: $detalles | IP: $ip
                        if (preg_match('/^\[(.*?)\]\s*\|\s*Usuario:\s*(.*?)\s*\|\s*Acción:\s*(.*?)\s*\|\s*Detalles:\s*(.*?)\s*\|\s*IP:\s*(.*?)$/', $linea, $matches)) {
                            $logsParseados[] = [
                                'fecha'    => trim($matches[1]),
                                'usuario'  => trim($matches[2]),
                                'accion'   => trim($matches[3]),
                                'detalles' => trim($matches[4]),
                                'ip'       => trim($matches[5])
                            ];
                        }
                    }
                }
            }

            // Ordenar por fecha descendente (más recientes primero)
            usort($logsParseados, function($a, $b) {
                return strtotime($b['fecha']) - strtotime($a['fecha']);
            });

            // Limitar a los últimos 500 registros para no saturar
            $logsParseados = array_slice($logsParseados, 0, 500);

            echo json_encode(ResponseHTTP::status200($logsParseados));
            exit;
        }
    }
}
