<?php
namespace App\Models;

use App\bd\ConnectionDB;
use App\bd\sql;
use App\Config\ResponseHTTP;
use App\Config\Security;

/**
 * EmpleadoModel — Gestiona la capa de datos del empleado/administrador.
 * Consume: sp_login_empleado, sp_listar_empleados, sp_crear_empleado,
 *          sp_editar_empleado, sp_desactivar_empleado, sp_reactivar_empleado,
 *          sp_registrar_intento_fallido_empleado, sp_resetear_intentos_empleado
 */
class EmpleadoModel extends ConnectionDB
{
    private static $nombre     = '';
    private static $apellido   = '';
    private static $correo     = '';
    private static $contrasena = '';
    private static $id_rol     = '';

    public function __construct(array $data)
    {
        self::$nombre     = $data['nombre']     ?? '';
        self::$apellido   = $data['apellido']   ?? '';
        self::$correo     = $data['correo']     ?? '';
        self::$contrasena = $data['contrasena'] ?? '';
        self::$id_rol     = $data['id_rol']     ?? '';
    }

    // --- Getters ---
    final public static function getNombre()     { return self::$nombre; }
    final public static function getApellido()   { return self::$apellido; }
    final public static function getCorreo()     { return self::$correo; }
    final public static function getContrasena() { return self::$contrasena; }
    final public static function getIdRol()      { return self::$id_rol; }

    // --- Setters ---
    final public static function setNombre($v)     { self::$nombre     = $v; }
    final public static function setApellido($v)   { self::$apellido   = $v; }
    final public static function setCorreo($v)     { self::$correo     = $v; }
    final public static function setContrasena($v) { self::$contrasena = $v; }
    final public static function setIdRol($v)      { self::$id_rol     = $v; }

    /**
     * login() — Autentica a un empleado/administrador.
     * SP: sp_login_empleado (OUT params)
     * Patrón: SET @vars → CALL sp → SELECT @vars
     */
    final public static function login()
    {
        try {
            $con = self::getConnection();

            // 1. Inicializar variables de sesión para OUT params
            $con->exec("SET @p_id=NULL, @p_nombre='', @p_apellido='', @p_hash='', @p_rol=NULL, @p_estado='', @p_bloqueado=NULL, @p_intentos=0");

            // 2. Llamar SP
            $stmt = $con->prepare("CALL sp_login_empleado(:correo, @p_id, @p_nombre, @p_apellido, @p_hash, @p_rol, @p_estado, @p_bloqueado, @p_intentos)");
            $stmt->execute([':correo' => self::getCorreo()]);
            $stmt->closeCursor();

            // 3. Leer valores OUT
            $res = $con->query("SELECT @p_id AS id_empleado, @p_nombre AS nombre, @p_apellido AS apellido,
                                       @p_hash AS contrasena_hash, @p_rol AS id_rol, @p_estado AS estado,
                                       @p_bloqueado AS bloqueado_hasta, @p_intentos AS intentos_fallidos")
                        ->fetch(\PDO::FETCH_ASSOC);

            // 4. Verificar si el empleado existe
            if (empty($res['id_empleado'])) {
                \App\Config\Logger::write('Intento fallido de login (Empleado)', self::getCorreo(), 'Usuario no existe');
                $con = null;
                return ResponseHTTP::status400('Correo o contraseña incorrectos.');
            }

            // 5. Verificar estado
            if ($res['estado'] === 'inactivo') {
                $con = null;
                return ResponseHTTP::status401('Tu cuenta está inactiva o bloqueada. Contacta al administrador.');
            }

            // 6. Verificar bloqueo temporal
            if (!empty($res['bloqueado_hasta']) && strtotime($res['bloqueado_hasta']) > time()) {
                $con = null;
                return ResponseHTTP::status401('Tu cuenta está bloqueada temporalmente. Intenta en 15 minutos.');
            }

            // 7. Validar contraseña
            if (!Security::validatePassword(self::getContrasena(), $res['contrasena_hash'])) {
                self::registrarIntentoFallido(self::getCorreo());
                \App\Config\Logger::write('Intento fallido de login (Empleado)', self::getCorreo(), 'Contraseña incorrecta');
                $con = null;
                return ResponseHTTP::status400('Correo o contraseña incorrectos.');
            }

            // 8. Éxito: resetear intentos y crear JWT
            self::resetearIntentos(self::getCorreo());

            $payload = [
                'id'      => (int)$res['id_empleado'],
                'nombre'  => $res['nombre'] . ' ' . $res['apellido'],
                'correo'  => self::getCorreo(),
                'id_rol'  => (int)$res['id_rol'],
                'tipo'    => 'empleado'
            ];
            $token = Security::createTokenJwt(Security::secretKey(), $payload);

            $data = [
                'id'      => (int)$res['id_empleado'],
                'nombre'  => $res['nombre'],
                'apellido'=> $res['apellido'],
                'correo'  => self::getCorreo(),
                'id_rol'  => (int)$res['id_rol'],
                'tipo'    => 'empleado',
                'token'   => $token,
                'access'  => 1
            ];

            $con = null;
            return ResponseHTTP::status200($data);

        } catch (\PDOException $e) {
            error_log('EmpleadoModel::login -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * listar($id_rol) — Lista empleados, opcionalmente filtrados por rol.
     * SP: sp_listar_empleados(p_id_rol)  — NULL = todos
     */
    final public static function listar($id_rol = null)
    {
        try {
            $con  = self::getConnection();
            $stmt = $con->prepare("CALL sp_listar_empleados(:id_rol)");
            $stmt->execute([':id_rol' => $id_rol]);
            $res  = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            $con = null;
            return $res;
        } catch (\PDOException $e) {
            error_log('EmpleadoModel::listar -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * crear() — Crea un nuevo empleado.
     * SP: sp_crear_empleado (OUT: p_resultado, p_codigo)
     * Resultado: 1=éxito, -1=correo duplicado
     */
    final public static function crear()
    {
        try {
            $con  = self::getConnection();
            $hash = Security::createPassword(self::getContrasena());

            $con->exec("SET @p_resultado=0, @p_codigo=''");
            $stmt = $con->prepare("CALL sp_crear_empleado(:nombre, :apellido, :correo, :hash, :id_rol, @p_resultado, @p_codigo)");
            $stmt->execute([
                ':nombre'   => self::getNombre(),
                ':apellido' => self::getApellido(),
                ':correo'   => self::getCorreo(),
                ':hash'     => $hash,
                ':id_rol'   => self::getIdRol()
            ]);
            $stmt->closeCursor();

            $res = $con->query("SELECT @p_resultado AS resultado, @p_codigo AS codigo_empleado")->fetch(\PDO::FETCH_ASSOC);

            if ($res['resultado'] == -1) {
                $con = null;
                return ResponseHTTP::status400('El correo ya está registrado.');
            }

            $data = [
                'message'         => 'Empleado creado exitosamente!',
                'codigo_empleado' => $res['codigo_empleado']
            ];
            $con = null;
            return ResponseHTTP::status201($data);

        } catch (\PDOException $e) {
            error_log('EmpleadoModel::crear -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * editar($id) — Edita los datos de un empleado.
     * SP: sp_editar_empleado (OUT: p_resultado)
     * Resultado: 1=éxito, -1=correo duplicado
     */
    final public static function editar($id)
    {
        try {
            $con = self::getConnection();
            $con->exec("SET @p_resultado=0");
            
            $nuevo_hash = null;
            if (!empty(self::getContrasena())) {
                $nuevo_hash = Security::createPassword(self::getContrasena());
            }

            $stmt = $con->prepare("CALL sp_editar_empleado(:id, :nombre, :apellido, :correo, :id_rol, :nuevo_hash, @p_resultado)");
            $stmt->execute([
                ':id'         => (int)$id,
                ':nombre'     => self::getNombre(),
                ':apellido'   => self::getApellido(),
                ':correo'     => self::getCorreo(),
                ':id_rol'     => self::getIdRol(),
                ':nuevo_hash' => $nuevo_hash
            ]);
            $stmt->closeCursor();

            $res = $con->query("SELECT @p_resultado AS resultado")->fetch(\PDO::FETCH_ASSOC);

            if ($res['resultado'] == -1) {
                $con = null;
                return ResponseHTTP::status400('El correo ya pertenece a otro empleado.');
            }

            $con = null;
            return ResponseHTTP::status200('Empleado actualizado exitosamente!');

        } catch (\PDOException $e) {
            error_log('EmpleadoModel::editar -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * desactivar($id) — Desactiva un empleado (borrado lógico).
     * SP: sp_desactivar_empleado
     */
    final public static function desactivar($id)
    {
        try {
            $con  = self::getConnection();
            $stmt = $con->prepare("CALL sp_desactivar_empleado(:id)");
            $stmt->execute([':id' => (int)$id]);
            $con = null;
            return ResponseHTTP::status200('Empleado desactivado exitosamente!');
        } catch (\PDOException $e) {
            error_log('EmpleadoModel::desactivar -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * reactivar($id) — Reactiva un empleado.
     * SP: sp_reactivar_empleado
     */
    final public static function reactivar($id)
    {
        try {
            $con  = self::getConnection();
            $stmt = $con->prepare("CALL sp_reactivar_empleado(:id)");
            $stmt->execute([':id' => (int)$id]);
            $con = null;
            return ResponseHTTP::status200('Empleado reactivado exitosamente!');
        } catch (\PDOException $e) {
            error_log('EmpleadoModel::reactivar -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * registrarIntentoFallido($correo) — Registra intento fallido.
     * SP: sp_registrar_intento_fallido_empleado (OUT: p_bloqueado)
     */
    final public static function registrarIntentoFallido($correo)
    {
        try {
            $con = self::getConnection();
            $con->exec("SET @p_bloqueado=0");
            $stmt = $con->prepare("CALL sp_registrar_intento_fallido_empleado(:correo, @p_bloqueado)");
            $stmt->execute([':correo' => $correo]);
            $stmt->closeCursor();
            $res = $con->query("SELECT @p_bloqueado AS bloqueado")->fetch(\PDO::FETCH_ASSOC);
            $con = null;
            return (bool)$res['bloqueado'];
        } catch (\PDOException $e) {
            error_log('EmpleadoModel::registrarIntentoFallido -> ' . $e);
            $con = null;
            return false;
        }
    }

    /**
     * resetearIntentos($correo) — Resetea intentos fallidos del empleado.
     * SP: sp_resetear_intentos_empleado
     */
    final public static function resetearIntentos($correo)
    {
        try {
            $con  = self::getConnection();
            $stmt = $con->prepare("CALL sp_resetear_intentos_empleado(:correo)");
            $stmt->execute([':correo' => $correo]);
            $stmt->closeCursor();
        } catch (\PDOException $e) {
            error_log('EmpleadoModel::resetearIntentos -> ' . $e);
        }
    }
    /**
     * generarTokenRecuperacion($correo) — Genera un token temporal para el empleado
     * SP: sp_generar_token_recuperacion_empleado
     */
    final public static function generarTokenRecuperacion($correo)
    {
        try {
            $con = self::getConnection();
            $con->exec("SET @p_token='', @p_resultado=0");
            $stmt = $con->prepare("CALL sp_generar_token_recuperacion_empleado(:correo, @p_token, @p_resultado)");
            $stmt->execute([':correo' => $correo]);
            $stmt->closeCursor();

            $res = $con->query("SELECT @p_token AS token, @p_resultado AS resultado")->fetch(\PDO::FETCH_ASSOC);

            if ($res['resultado'] == 0) {
                $con = null;
                return ResponseHTTP::status400("El correo no está registrado o la cuenta está inactiva.");
            }

            $con = null;
            return ResponseHTTP::status200(["token" => $res['token'], "message" => "Token generado exitosamente."]);
        } catch (\PDOException $e) {
            error_log('EmpleadoModel::generarTokenRecuperacion -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * validarTokenRecuperacion($token, $nueva_contrasena)
     * SP: sp_validar_token_recuperacion_empleado
     */
    final public static function validarTokenRecuperacion($token, $nueva_contrasena)
    {
        try {
            $con = self::getConnection();
            $hash = Security::createPassword($nueva_contrasena);

            $con->exec("SET @p_resultado=0");
            $stmt = $con->prepare("CALL sp_validar_token_recuperacion_empleado(:token, :hash, @p_resultado)");
            $stmt->execute([
                ':token' => $token,
                ':hash' => $hash
            ]);
            $stmt->closeCursor();

            $res = $con->query("SELECT @p_resultado AS resultado")->fetch(\PDO::FETCH_ASSOC);

            if ($res['resultado'] == -1) {
                $con = null;
                return ResponseHTTP::status400("El token es inválido o no existe.");
            } else if ($res['resultado'] == -2) {
                $con = null;
                return ResponseHTTP::status400("El token ha expirado. Solicite uno nuevo.");
            }

            $con = null;
            return ResponseHTTP::status200("Contraseña actualizada exitosamente.");
        } catch (\PDOException $e) {
            error_log('EmpleadoModel::validarTokenRecuperacion -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }
}
