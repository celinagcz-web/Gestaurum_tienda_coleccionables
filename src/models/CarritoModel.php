<?php
namespace App\Models;

use App\bd\ConnectionDB;
use App\Config\ResponseHTTP;

/**
 * CarritoModel — Gestiona la capa de datos del carrito de compras.
 * Consume: sp_ver_carrito, sp_agregar_al_carrito, sp_actualizar_cantidad_carrito, sp_eliminar_del_carrito
 */
class CarritoModel extends ConnectionDB
{
    final public static function verCarrito($id_cliente)
    {
        try {
            $con  = self::getConnection();
            $stmt = $con->prepare("CALL sp_ver_carrito(:id_cliente)");
            $stmt->execute([':id_cliente' => (int)$id_cliente]);
            $res  = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            $stmt->closeCursor();
            $con = null;
            return $res;
        } catch (\PDOException $e) {
            error_log('CarritoModel::verCarrito -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    final public static function agregar($id_cliente, $id_articulo, $cantidad)
    {
        try {
            $con = self::getConnection();
            $con->exec("SET @p_resultado=0");
            $stmt = $con->prepare("CALL sp_agregar_al_carrito(:id_cliente, :id_articulo, :cantidad, @p_resultado)");
            $stmt->execute([
                ':id_cliente'  => (int)$id_cliente,
                ':id_articulo' => (int)$id_articulo,
                ':cantidad'    => (int)$cantidad
            ]);
            $stmt->closeCursor();

            $res = $con->query("SELECT @p_resultado AS resultado")->fetch(\PDO::FETCH_ASSOC);
            $resCode = (int)$res['resultado'];

            if ($resCode === -1) {
                $con = null;
                die(json_encode(ResponseHTTP::status400('El artículo no está disponible o no tiene stock.')));
            } else if ($resCode === -2) {
                $con = null;
                die(json_encode(ResponseHTTP::status400('La cantidad solicitada supera el stock disponible.')));
            }

            $con = null;
            return "Artículo agregado al carrito correctamente.";

        } catch (\PDOException $e) {
            error_log('CarritoModel::agregar -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    final public static function actualizarCantidad($id_detalle, $nueva_cantidad)
    {
        try {
            $con = self::getConnection();
            $con->exec("SET @p_resultado=0");
            $stmt = $con->prepare("CALL sp_actualizar_cantidad_carrito(:id_detalle, :nueva_cantidad, @p_resultado)");
            $stmt->execute([
                ':id_detalle'     => (int)$id_detalle,
                ':nueva_cantidad' => (int)$nueva_cantidad
            ]);
            $stmt->closeCursor();

            $res = $con->query("SELECT @p_resultado AS resultado")->fetch(\PDO::FETCH_ASSOC);
            $resCode = (int)$res['resultado'];

            if ($resCode === -1) {
                $con = null;
                die(json_encode(ResponseHTTP::status400('Stock insuficiente. Se ha ajustado la cantidad al máximo disponible.')));
            }

            $con = null;
            return "Cantidad actualizada correctamente.";

        } catch (\PDOException $e) {
            error_log('CarritoModel::actualizarCantidad -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    final public static function eliminar($id_detalle, $id_cliente)
    {
        try {
            $con  = self::getConnection();
            $stmt = $con->prepare("CALL sp_eliminar_del_carrito(:id_detalle, :id_cliente)");
            $stmt->execute([
                ':id_detalle' => (int)$id_detalle,
                ':id_cliente' => (int)$id_cliente
            ]);
            $con = null;
            return "Artículo eliminado del carrito.";
        } catch (\PDOException $e) {
            error_log('CarritoModel::eliminar -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }
}
