<?php
namespace App\Config;

class ErrorLogs {
    public static function activa_error_logs() {
        error_reporting(E_ALL); // Activa la notificación de todos los errores
        ini_set('ignore_repeated_errors', 1); //evitar los errores repetidos 
        ini_set('display_errors', 0); // No mostrar los errores en pantalla
        ini_set('log_errors', 1); // Habilitar el registro de errores en un archivo
        ini_set('error_log', dirname(__DIR__) . '/logs/php-error.log'); // Especificar la ruta del archivo de registro de errores
    }
}