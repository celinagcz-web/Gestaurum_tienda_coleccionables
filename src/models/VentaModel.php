<?php
namespace App\Models;

use App\bd\ConnectionDB;
use App\Config\ResponseHTTP;

/**
 * VentaModel — Gestiona ventas y estadísticas del dashboard.
 * Consume: sp_listar_ventas_general, sp_estadisticas
 *
 * NOTA: sp_estadisticas retorna 6 result sets distintos.
 * Se usa PDO::nextRowset() para iterar sobre todos ellos.
 */
class VentaModel extends ConnectionDB
{
    /**
     * listarGeneral($fecha_ini, $fecha_fin, $id_cliente, $id_empleado)
     * SP: sp_listar_ventas_general
     * Todos los parámetros son opcionales (NULL = sin filtro)
     */
    final public static function listarGeneral($fecha_ini = null, $fecha_fin = null, $id_cliente = null, $id_empleado = null)
    {
        try {
            $con  = self::getConnection();
            $stmt = $con->prepare("CALL sp_listar_ventas_general(:fecha_ini, :fecha_fin, :id_cliente, :id_empleado)");
            $stmt->execute([
                ':fecha_ini'   => !empty($fecha_ini)   ? $fecha_ini   : null,
                ':fecha_fin'   => !empty($fecha_fin)   ? $fecha_fin   : null,
                ':id_cliente'  => !empty($id_cliente)  ? (int)$id_cliente  : null,
                ':id_empleado' => !empty($id_empleado) ? (int)$id_empleado : null
            ]);
            $res = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            $con = null;
            return $res;
        } catch (\PDOException $e) {
            error_log('VentaModel::listarGeneral -> ' . $e->getMessage());
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * obtenerEstadisticas($fecha_ini, $fecha_fin)
     * SP: sp_estadisticas — Retorna 6 result sets:
     *   RS0: top_articulos   (articulo, total_vendido)
     *   RS1: top_clientes    (cliente, total_compras)
     *   RS2: top_empleados   (empleado, ventas_realizadas)
     *   RS3: carritos_aband  (carritos_abandonados)
     *   RS4: stock_bajo      (nombre, stock)
     *   RS5: resumen         (total_ventas, ingresos_totales)
     *
     * Usa nextRowset() para avanzar entre result sets.
     */
    final public static function obtenerEstadisticas($fecha_ini = null, $fecha_fin = null)
    {
        try {
            $con  = self::getConnection();
            $stmt = $con->prepare("CALL sp_estadisticas(:fecha_ini, :fecha_fin)");
            $stmt->execute([
                ':fecha_ini' => !empty($fecha_ini) ? $fecha_ini : null,
                ':fecha_fin' => !empty($fecha_fin) ? $fecha_fin : null
            ]);

            // RS0: Top 5 artículos más vendidos
            $top_articulos = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            // RS1: Top 5 clientes
            $stmt->nextRowset();
            $top_clientes = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            // RS2: Top 5 empleados
            $stmt->nextRowset();
            $top_empleados = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            // RS3: Carritos abandonados (1 fila: carritos_abandonados)
            $stmt->nextRowset();
            $carritos_row   = $stmt->fetch(\PDO::FETCH_ASSOC);
            $carritos_aband = $carritos_row ? ($carritos_row['carritos_abandonados'] ?? 0) : 0;

            // RS4: Artículos con stock bajo (< 5)
            $stmt->nextRowset();
            $stock_bajo = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            // RS5: Resumen total de ventas e ingresos
            $stmt->nextRowset();
            $resumen_row    = $stmt->fetch(\PDO::FETCH_ASSOC);
            $total_ventas   = $resumen_row ? ($resumen_row['total_ventas'] ?? 0) : 0;
            $ingresos_total = $resumen_row ? ($resumen_row['ingresos_totales'] ?? '0.00') : '0.00';

            $con = null;
            return [
                'top_articulos'      => $top_articulos,
                'top_clientes'       => $top_clientes,
                'top_empleados'      => $top_empleados,
                'carritos_abandonados' => (int)$carritos_aband,
                'stock_bajo'         => $stock_bajo,
                'resumen'            => [
                    'total_ventas'    => (int)$total_ventas,
                    'ingresos_totales' => (float)$ingresos_total
                ]
            ];

        } catch (\PDOException $e) {
            error_log('VentaModel::obtenerEstadisticas -> ' . $e->getMessage());
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * checkout($id_cliente, $id_empleado, $id_metodo, $referencia)
     * SP: sp_generar_venta
     */
    final public static function checkout($id_cliente, $id_empleado, $id_metodo, $referencia)
    {
        try {
            $con = self::getConnection();
            $con->exec("SET @p_resultado=0, @p_id_venta=0, @p_folio=''");
            $stmt = $con->prepare("CALL sp_generar_venta(:id_cliente, :id_empleado, :id_metodo, :referencia, @p_resultado, @p_id_venta, @p_folio)");
            $stmt->execute([
                ':id_cliente'  => (int)$id_cliente,
                ':id_empleado' => (int)$id_empleado,
                ':id_metodo'   => (int)$id_metodo,
                ':referencia'  => $referencia
            ]);
            $stmt->closeCursor();

            $res = $con->query("SELECT @p_resultado AS resultado, @p_id_venta AS id_venta, @p_folio AS folio")->fetch(\PDO::FETCH_ASSOC);
            $resCode = (int)$res['resultado'];

            if ($resCode === -1) {
                $con = null;
                return ResponseHTTP::status400('El carrito está vacío.');
            } else if ($resCode === -2) {
                $con = null;
                return ResponseHTTP::status400('Algunos artículos no tienen stock suficiente.');
            } else if ($resCode === -3) {
                $con = null;
                return ResponseHTTP::status500('Error al generar la venta.');
            }

            $con = null;
            return ResponseHTTP::status201([
                "message" => "Venta generada exitosamente.",
                'folio'   => $res['folio']
            ]);

        } catch (\PDOException $e) {
            error_log('VentaModel::checkout -> ' . $e->getMessage());
            $con = null;
            return ResponseHTTP::status500();
        }
    }

    /**
     * obtenerDetalle($id_venta, $id_cliente)
     * SP: sp_detalle_venta
     * Retorna los items de una venta para el cliente especificado.
     */
    final public static function obtenerDetalle($id_venta, $id_cliente)
    {
        try {
            $con  = self::getConnection();
            $stmt = $con->prepare("CALL sp_detalle_venta(:id_venta, :id_cliente)");
            $stmt->execute([
                ':id_venta'   => (int)$id_venta,
                ':id_cliente' => (int)$id_cliente
            ]);
            $res = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            $con = null;
            return $res;
        } catch (\PDOException $e) {
            error_log('VentaModel::obtenerDetalle -> ' . $e->getMessage());
            $con = null;
            return [];
        }
    }
}
