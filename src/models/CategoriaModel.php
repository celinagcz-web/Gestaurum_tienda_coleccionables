
hola 
<?php
namespace App\Models;

use App\bd\ConnectionDB;
use App\Config\ResponseHTTP;

/**
 * CategoriaModel — Gestiona la capa de datos de categorías.
 * Consume: sp_listar_categorias, sp_listar_categorias_admin,
 *          sp_crear_categoria, sp_editar_categoria,
 *          sp_desactivar_categoria, sp_reactivar_categoria
 */
class CategoriaModel extends ConnectionDB
{
    /**
     * listarAdmin() — Lista todas las categorías (activas e inactivas) para el panel admin.
     * SP: sp_listar_categorias_admin
     */
    final public static function listarAdmin()
    {
        try {
            $con  = self::getConnection();
            $stmt = $con->prepare("CALL sp_listar_categorias_admin()");
            $stmt->execute();
            $res  = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            $con = null;
            return $res;
        } catch (\PDOException $e) {
            error_log('CategoriaModel::listarAdmin -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * listar() — Lista solo categorías activas (para el frontend público).
     * SP: sp_listar_categorias
     */
    final public static function listar()
    {
        try {
            $con  = self::getConnection();
            $stmt = $con->prepare("CALL sp_listar_categorias()");
            $stmt->execute();
            $res  = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            $con = null;
            return $res;
        } catch (\PDOException $e) {
            error_log('CategoriaModel::listar -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * crear($nombre, $descripcion) — Crea una nueva categoría.
     * SP: sp_crear_categoria (OUT: p_resultado)
     * Resultado: 1=éxito, -1=nombre duplicado
     */
    final public static function crear($nombre, $descripcion)
    {
        try {
            $con = self::getConnection();
            $con->exec("SET @p_resultado=0");
            $stmt = $con->prepare("CALL sp_crear_categoria(:nombre, :descripcion, @p_resultado)");
            $stmt->execute([
                ':nombre'      => $nombre,
                ':descripcion' => $descripcion
            ]);
            $stmt->closeCursor();

            $res = $con->query("SELECT @p_resultado AS resultado")->fetch(\PDO::FETCH_ASSOC);

            if ($res['resultado'] == -1) {
                $con = null;
                return ResponseHTTP::status400('Ya existe una categoría con ese nombre.');
            }

            $con = null;
            return ResponseHTTP::status201('Categoría creada exitosamente!');

        } catch (\PDOException $e) {
            error_log('CategoriaModel::crear -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * editar($id, $nombre, $descripcion) — Edita una categoría existente.
     * SP: sp_editar_categoria (OUT: p_resultado)
     * Resultado: 1=éxito, -1=nombre duplicado en otra categoría
     */
    final public static function editar($id, $nombre, $descripcion)
    {
        try {
            $con = self::getConnection();
            $con->exec("SET @p_resultado=0");
            $stmt = $con->prepare("CALL sp_editar_categoria(:id, :nombre, :descripcion, @p_resultado)");
            $stmt->execute([
                ':id'          => (int)$id,
                ':nombre'      => $nombre,
                ':descripcion' => $descripcion
            ]);
            $stmt->closeCursor();

            $res = $con->query("SELECT @p_resultado AS resultado")->fetch(\PDO::FETCH_ASSOC);

            if ($res['resultado'] == -1) {
                $con = null;
                return ResponseHTTP::status400('Ya existe otra categoría con ese nombre.');
            }

            $con = null;
            return ResponseHTTP::status200('Categoría actualizada exitosamente!');

        } catch (\PDOException $e) {
            error_log('CategoriaModel::editar -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * desactivar($id) — Desactiva una categoría (borrado lógico).
     * SP: sp_desactivar_categoria
     */
    final public static function desactivar($id)
    {
        try {
            $con  = self::getConnection();
            $stmt = $con->prepare("CALL sp_desactivar_categoria(:id)");
            $stmt->execute([':id' => (int)$id]);
            $con = null;
            return ResponseHTTP::status200('Categoría desactivada exitosamente!');
        } catch (\PDOException $e) {
            error_log('CategoriaModel::desactivar -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * reactivar($id) — Reactiva una categoría.
     * SP: sp_reactivar_categoria
     */
    final public static function reactivar($id)
    {
        try {
            $con  = self::getConnection();
            $stmt = $con->prepare("CALL sp_reactivar_categoria(:id)");
            $stmt->execute([':id' => (int)$id]);
            $con = null;
            return ResponseHTTP::status200('Categoría reactivada exitosamente!');
        } catch (\PDOException $e) {
            error_log('CategoriaModel::reactivar -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }
}
