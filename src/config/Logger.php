<?php
namespace App\Config;

class Logger {
    public static function write($accion, $usuario, $detalles = '') {
        $fecha = date('Y-m-d H:i:s');
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $log = "[$fecha] | Usuario: $usuario | Acción: $accion | Detalles: $detalles | IP: $ip" . PHP_EOL;
        $directorio = dirname(__DIR__) . '/logs';
        
        if (!is_dir($directorio)) {
            mkdir($directorio, 0777, true);
        }
        
        $archivo = $directorio . '/actividad_' . date('Y-m-d') . '.log';
        file_put_contents($archivo, $log, FILE_APPEND);
    }
}
