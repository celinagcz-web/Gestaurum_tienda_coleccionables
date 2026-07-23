<?php
namespace App\Models;

use App\bd\ConnectionDB;
use App\Config\ResponseHTTP;

/**
 * ArticuloModel — Gestiona la capa de datos de artículos/inventario.
 * Consume: sp_listar_inventario_admin, sp_crear_articulo, sp_editar_articulo,
 *          sp_desactivar_articulo, sp_reactivar_articulo, sp_asignar_categorias_articulo
 */
class ArticuloModel extends ConnectionDB
{
    /**
     * listarAdmin() — Lista todos los artículos con su estado (activos e inactivos).
     * SP: sp_listar_inventario_admin
     */
    final public static function listarAdmin()
    {
        try {
            $con  = self::getConnection();
            $stmt = $con->prepare("CALL sp_listar_inventario_admin()");
            $stmt->execute();
            $res  = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            $stmt->closeCursor();

            // Cargar categorías para cada artículo
            $stmtCats = $con->prepare("
                SELECT ac.id_categoria, c.nombre AS nombre_categoria 
                FROM articulo_categoria ac 
                INNER JOIN categoria c ON ac.id_categoria = c.id_categoria 
                WHERE ac.id_articulo = :id
            ");

            foreach ($res as &$art) {
                $stmtCats->execute([':id' => $art['id_articulo']]);
                $art['categorias'] = $stmtCats->fetchAll(\PDO::FETCH_ASSOC);
            }

            $con = null;
            return $res;
        } catch (\PDOException $e) {
            error_log('ArticuloModel::listarAdmin -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * crear($datos) — Crea un nuevo artículo y retorna su ID.
     * SP: sp_crear_articulo (OUT: p_id_articulo)
     * $datos = [nombre, descripcion, precio, stock, foto_url]
     */
    final public static function crear($datos)
    {
        try {
            $con = self::getConnection();
            $con->exec("SET @p_id_articulo=0");
            $stmt = $con->prepare("CALL sp_crear_articulo(:nombre, :descripcion, :precio, :stock, :foto_url, @p_id_articulo)");
            $stmt->execute([
                ':nombre'      => $datos['nombre'],
                ':descripcion' => $datos['descripcion'] ?? null,
                ':precio'      => $datos['precio'],
                ':stock'       => $datos['stock'],
                ':foto_url'    => $datos['foto_url'] ?? null
            ]);
            $stmt->closeCursor();

            $res = $con->query("SELECT @p_id_articulo AS id_articulo")->fetch(\PDO::FETCH_ASSOC);

            $con = null;
            return (int)$res['id_articulo'];

        } catch (\PDOException $e) {
            error_log('ArticuloModel::crear -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * editar($id, $datos) — Edita un artículo existente.
     * SP: sp_editar_articulo
     */
    final public static function editar($id, $datos)
    {
        try {
            $con  = self::getConnection();
            $stmt = $con->prepare("CALL sp_editar_articulo(:id, :nombre, :descripcion, :precio, :stock, :foto_url)");
            $stmt->execute([
                ':id'          => (int)$id,
                ':nombre'      => $datos['nombre'],
                ':descripcion' => $datos['descripcion'] ?? null,
                ':precio'      => $datos['precio'],
                ':stock'       => $datos['stock'],
                ':foto_url'    => $datos['foto_url'] ?? null
            ]);
            $con = null;
            return true;
        } catch (\PDOException $e) {
            error_log('ArticuloModel::editar -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * desactivar($id) — Desactiva un artículo (borrado lógico).
     * SP: sp_desactivar_articulo (también marca ítems del carrito como eliminados)
     */
    final public static function desactivar($id)
    {
        try {
            $con  = self::getConnection();
            $stmt = $con->prepare("CALL sp_desactivar_articulo(:id)");
            $stmt->execute([':id' => (int)$id]);
            $con = null;
            return ResponseHTTP::status200('Artículo desactivado exitosamente!');
        } catch (\PDOException $e) {
            error_log('ArticuloModel::desactivar -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * reactivar($id) — Reactiva un artículo.
     * SP: sp_reactivar_articulo
     */
    final public static function reactivar($id)
    {
        try {
            $con  = self::getConnection();
            $stmt = $con->prepare("CALL sp_reactivar_articulo(:id)");
            $stmt->execute([':id' => (int)$id]);
            $con = null;
            return ResponseHTTP::status200('Artículo reactivado exitosamente!');
        } catch (\PDOException $e) {
            error_log('ArticuloModel::reactivar -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * asignarCategorias($id_articulo, $categorias) — Asigna hasta 3 categorías a un artículo.
     * SP: sp_asignar_categorias_articulo(id, cat1, cat2, cat3)
     * Si hay menos de 3 categorías, se rellena con NULL.
     * $categorias = array de IDs (máx. 3 elementos)
     */
    final public static function asignarCategorias($id_articulo, $categorias)
    {
        // Asegurar exactamente 3 posiciones (rellenar con NULL si faltan)
        $cats = array_values(array_filter($categorias, 'is_numeric'));
        $cat1 = isset($cats[0]) ? (int)$cats[0] : null;
        $cat2 = isset($cats[1]) ? (int)$cats[1] : null;
        $cat3 = isset($cats[2]) ? (int)$cats[2] : null;

        try {
            $con  = self::getConnection();
            $stmt = $con->prepare("CALL sp_asignar_categorias_articulo(:id, :cat1, :cat2, :cat3)");
            $stmt->execute([
                ':id'   => (int)$id_articulo,
                ':cat1' => $cat1,
                ':cat2' => $cat2,
                ':cat3' => $cat3
            ]);
            $con = null;
            return true;
        } catch (\PDOException $e) {
            error_log('ArticuloModel::asignarCategorias -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }
}
