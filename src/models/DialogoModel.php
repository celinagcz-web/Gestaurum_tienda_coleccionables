<?php
namespace App\Models;

use App\bd\ConnectionDB;
use App\Config\ResponseHTTP;
use PDO;

class DialogoModel extends ConnectionDB
{
    /**
     * obtenerDialogos($codigo_idioma)
     * SP: sp_get_dialogos
     */
    final public static function obtenerDialogos($codigo_idioma)
    {
        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_get_dialogos(:codigo_idioma)");
            $stmt->execute([':codigo_idioma' => $codigo_idioma]);
            $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $stmt->closeCursor();

            if (empty($res)) {
                $con = null;
                return ResponseHTTP::status404("No se encontraron diálogos para el idioma '{$codigo_idioma}'.");
            }

            // Convertir a un mapa clave-valor para el frontend
            $dialogos = [];
            foreach ($res as $row) {
                $dialogos[$row['clave']] = $row['valor'];
            }

            $con = null;
            return ResponseHTTP::status200($dialogos);
        } catch (\PDOException $e) {
            error_log('DialogoModel::obtenerDialogos -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }
}
