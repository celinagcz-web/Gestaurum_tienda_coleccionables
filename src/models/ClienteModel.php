<?php
namespace App\Models;

use App\bd\ConnectionDB;
use App\bd\sql;
use App\Config\ResponseHTTP;
use App\Config\Security;

/**
 * ClienteModel — Gestiona la capa de datos del cliente.
 * Consume los SPs: sp_login_cliente, sp_registrar_cliente,
 * sp_registrar_intento_fallido_cliente, sp_resetear_intentos_cliente
 */
class ClienteModel extends ConnectionDB
{
    // Propiedades estáticas del modelo
    private static $correo        = '';
    private static $contrasena    = '';
    private static $nombre        = '';
    private static $apellido      = '';
    private static $telefono      = '';

    // Constructor: inicializa propiedades desde array
    public function __construct(array $data)
    {
        self::$correo     = $data['correo']     ?? '';
        self::$contrasena = $data['contrasena'] ?? '';
        self::$nombre     = $data['nombre']     ?? '';
        self::$apellido   = $data['apellido']   ?? '';
        self::$telefono   = $data['telefono']   ?? '';
    }

    // --- Getters ---
    final public static function getCorreo()     { return self::$correo; }
    final public static function getContrasena() { return self::$contrasena; }
    final public static function getNombre()     { return self::$nombre; }
    final public static function getApellido()   { return self::$apellido; }
    final public static function getTelefono()   { return self::$telefono; }

    // --- Setters ---
    final public static function setCorreo($v)     { self::$correo     = $v; }
    final public static function setContrasena($v) { self::$contrasena = $v; }
    final public static function setNombre($v)     { self::$nombre     = $v; }
    final public static function setApellido($v)   { self::$apellido   = $v; }
    final public static function setTelefono($v)   { self::$telefono   = $v; }

    /**
     * login() — Autentica a un cliente por correo y contraseña.
     * SP: sp_login_cliente (parámetros OUT)
     * Patrón: SET @vars → CALL sp → SELECT @vars
     * 
     * Evidencia de uso de IA (Req 14)
     * Prompt IA (Gemini 1.5 Pro): "Genera el código en PHP usando PDO para consumir 
     * un Procedimiento Almacenado MySQL que retorna valores usando parámetros OUT, 
     * implementando seguridad contra fuerza bruta y validación de hash bcrypt."
     */
    final public static function login()
    {
        try {
            $con = self::getConnection();

            // 1. Inicializar variables de sesión MySQL para los OUT params
            $con->exec("SET @p_id=NULL, @p_codigo='', @p_nombre='', @p_apellido='', @p_hash='', @p_estado='', @p_bloqueado=NULL, @p_intentos=0");

            // 2. Llamar el SP
            $stmt = $con->prepare("CALL sp_login_cliente(:correo, @p_id, @p_codigo, @p_nombre, @p_apellido, @p_hash, @p_estado, @p_bloqueado, @p_intentos)");
            $stmt->execute([':correo' => self::getCorreo()]);
            $stmt->closeCursor();

            // 3. Leer los valores OUT
            $res = $con->query("SELECT @p_id AS id_cliente, @p_codigo AS codigo_membresia, @p_nombre AS nombre, @p_apellido AS apellido,
                                       @p_hash AS contrasena_hash, @p_estado AS estado,
                                       @p_bloqueado AS bloqueado_hasta, @p_intentos AS intentos_fallidos")
                        ->fetch(\PDO::FETCH_ASSOC);

            // 4. Verificar si el usuario existe
            if (empty($res['id_cliente'])) {
                \App\Config\Logger::write('Intento fallido de login (Cliente)', self::getCorreo(), 'Usuario no existe');
                $con = null;
                return ResponseHTTP::status400('Correo o contraseña incorrectos.');
            }

            // 5. Verificar estado
            if ($res['estado'] === 'bloqueado') {
                $con = null;
                return ResponseHTTP::status401('Tu cuenta está bloqueada temporalmente. Intenta en 15 minutos.');
            }
            if ($res['estado'] === 'inactivo') {
                $con = null;
                return ResponseHTTP::status401('Tu cuenta está inactiva. Contacta al administrador.');
            }

            // 6. Validar contraseña
            if (!Security::validatePassword(self::getContrasena(), $res['contrasena_hash'])) {
                // Registrar intento fallido
                self::registrarIntentoFallido(self::getCorreo());
                \App\Config\Logger::write('Intento fallido de login (Cliente)', self::getCorreo(), 'Contraseña incorrecta');
                $con = null;
                return ResponseHTTP::status400('Correo o contraseña incorrectos.');
            }

            // 7. Resetear intentos y crear JWT
            self::resetearIntentos(self::getCorreo());

            $payload = [
                'id'       => (int)$res['id_cliente'],
                'nombre'   => $res['nombre'] . ' ' . $res['apellido'],
                'codigo_membresia' => $res['codigo_membresia'],
                'id_rol'   => 0, // 0 = cliente
                'tipo'     => 'cliente'
            ];
            $token = Security::createTokenJwt(Security::secretKey(), $payload);
            
            $telefonoStr = '';

            $data = [
                'id'       => (int)$res['id_cliente'],
                'nombre'   => $res['nombre'],
                'apellido' => $res['apellido'],
                'membresia'=> $res['codigo_membresia'],
                'correo'   => self::getCorreo(),
                'telefono' => $telefonoStr,
                'id_rol'   => 0,
                'tipo'     => 'cliente',
                'token'    => $token,
                'access'   => 1
            ];

            $con = null;
            return ResponseHTTP::status200($data);

        } catch (\PDOException $e) {
            error_log('ClienteModel::login -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * registrar() — Registra un nuevo cliente.
     * SP: sp_registrar_cliente (OUT: p_resultado, p_codigo_mem)
     */
    final public static function registrar()
    {
        try {
            $con = self::getConnection();
            $hash = Security::createPassword(self::getContrasena());

            $con->exec("SET @p_resultado=0, @p_codigo_mem=''");
            $stmt = $con->prepare("CALL sp_registrar_cliente(:nombre, :apellido, :correo, :hash, :telefono, @p_resultado, @p_codigo_mem)");
            $stmt->execute([
                ':nombre'   => self::getNombre(),
                ':apellido' => self::getApellido(),
                ':correo'   => self::getCorreo(),
                ':hash'     => $hash,
                ':telefono' => self::getTelefono()
            ]);
            $stmt->closeCursor();

            $res = $con->query("SELECT @p_resultado AS resultado, @p_codigo_mem AS codigo_membresia")->fetch(\PDO::FETCH_ASSOC);

            if ($res['resultado'] == -1) {
                $con = null;
                return ResponseHTTP::status400('El correo ya está registrado en el sistema.');
            }

            $data = [
                'message'          => 'Cliente registrado exitosamente!',
                'codigo_membresia' => $res['codigo_membresia']
            ];
            $con = null;
            return ResponseHTTP::status201($data);

        } catch (\PDOException $e) {
            error_log('ClienteModel::registrar -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * listarAdmin() — Obtiene la lista de clientes (admin).
     */
    final public static function listarAdmin()
    {
        try {
            $con = self::getConnection();
            $stmt = $con->query("CALL sp_listar_clientes_admin()");
            $clientes = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            $stmt->closeCursor();

            $con = null;
            return ResponseHTTP::status200($clientes);
        } catch (\PDOException $e) {
            error_log('ClienteModel::listarAdmin -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * cambiarEstado($id_cliente, $nuevo_estado)
     */
    final public static function cambiarEstado($id_cliente, $nuevo_estado)
    {
        try {
            $con = self::getConnection();
            $con->exec("SET @p_resultado=0");
            $stmt = $con->prepare("CALL sp_cambiar_estado_cliente(:id, :estado, @p_resultado)");
            $stmt->execute([
                ':id' => $id_cliente,
                ':estado' => $nuevo_estado
            ]);
            $stmt->closeCursor();

            $res = $con->query("SELECT @p_resultado AS resultado")->fetch(\PDO::FETCH_ASSOC);

            if ($res['resultado'] == -1) {
                $con = null;
                return ResponseHTTP::status400("El cliente no existe.");
            }

            $con = null;
            return ResponseHTTP::status200("Estado del cliente actualizado exitosamente.");
        } catch (\PDOException $e) {
            error_log('ClienteModel::cambiarEstado -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * registrarIntentoFallido($correo) — Registra un intento fallido de login.
     * SP: sp_registrar_intento_fallido_cliente (OUT: p_bloqueado)
     */
    final public static function registrarIntentoFallido($correo)
    {
        try {
            $con = self::getConnection();
            $con->exec("SET @p_bloqueado=0");
            $stmt = $con->prepare("CALL sp_registrar_intento_fallido_cliente(:correo, @p_bloqueado)");
            $stmt->execute([':correo' => $correo]);
            $stmt->closeCursor();
            $res = $con->query("SELECT @p_bloqueado AS bloqueado")->fetch(\PDO::FETCH_ASSOC);
            $con = null;
            return (bool)$res['bloqueado'];
        } catch (\PDOException $e) {
            error_log('ClienteModel::registrarIntentoFallido -> ' . $e);
            $con = null;
            return false;
        }
    }

    /**
     * resetearIntentos($correo) — Resetea los intentos fallidos del cliente.
     * SP: sp_resetear_intentos_cliente
     */
    final public static function resetearIntentos($correo)
    {
        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_resetear_intentos_cliente(:correo)");
            $stmt->execute([':correo' => $correo]);
            $stmt->closeCursor();
        } catch (\PDOException $e) {
            error_log('ClienteModel::resetearIntentos -> ' . $e);
        }
    }

    /**
     * editarPerfil($id) — Edita el perfil del cliente logueado.
     * SP: sp_editar_perfil_cliente
     */
    final public static function editarPerfil($id)
    {
        try {
            $con = self::getConnection();
            $con->exec("SET @p_resultado=0");
            
            $nuevo_hash = null;
            if (!empty(self::getContrasena())) {
                $nuevo_hash = Security::createPassword(self::getContrasena());
            }

            $stmt = $con->prepare("CALL sp_editar_perfil_cliente(:id, :nombre, :apellido, :telefono, :nuevo_hash, @p_resultado)");
            $stmt->execute([
                ':id'         => (int)$id,
                ':nombre'     => self::getNombre(),
                ':apellido'   => self::getApellido(),
                ':telefono'   => self::getTelefono(),
                ':nuevo_hash' => $nuevo_hash
            ]);
            $stmt->closeCursor();

            $res = $con->query("SELECT @p_resultado AS resultado")->fetch(\PDO::FETCH_ASSOC);

            if ($res['resultado'] == -1) {
                $con = null;
                return ResponseHTTP::status400("El cliente no existe o está inactivo.");
            }

            $con = null;
            return ResponseHTTP::status200("Perfil actualizado exitosamente.");
        } catch (\PDOException $e) {
            error_log('ClienteModel::editarPerfil -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }
    /**
     * generarTokenRecuperacion($correo) — Genera un token temporal para el cliente
     * SP: sp_generar_token_recuperacion
     */
    final public static function generarTokenRecuperacion($correo)
    {
        try {
            $con = self::getConnection();
            $con->exec("SET @p_token='', @p_resultado=0");
            $stmt = $con->prepare("CALL sp_generar_token_recuperacion(:correo, @p_token, @p_resultado)");
            $stmt->execute([':correo' => $correo]);
            $stmt->closeCursor();

            $res = $con->query("SELECT @p_token AS token, @p_resultado AS resultado")->fetch(\PDO::FETCH_ASSOC);

            if ($res['resultado'] == -1) {
                $con = null;
                return ResponseHTTP::status400("El correo no está registrado o la cuenta está inactiva.");
            }

            $con = null;
            return ResponseHTTP::status200(["token" => $res['token'], "message" => "Token generado exitosamente."]);
        } catch (\PDOException $e) {
            error_log('ClienteModel::generarTokenRecuperacion -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * validarTokenRecuperacion($token, $nueva_contrasena)
     * SP: sp_validar_token_recuperacion
     */
    final public static function validarTokenRecuperacion($token, $nueva_contrasena)
    {
        try {
            $con = self::getConnection();
            $hash = Security::createPassword($nueva_contrasena);

            $con->exec("SET @p_resultado=0");
            $stmt = $con->prepare("CALL sp_validar_token_recuperacion(:token, :hash, @p_resultado)");
            $stmt->execute([':token' => $token, ':hash' => $hash]);
            $stmt->closeCursor();

            $res = $con->query("SELECT @p_resultado AS resultado")->fetch(\PDO::FETCH_ASSOC);

            if ($res['resultado'] == -1) {
                $con = null;
                return ResponseHTTP::status400("El token es inválido.");
            }
            if ($res['resultado'] == -2) {
                $con = null;
                return ResponseHTTP::status400("El token ha expirado.");
            }

            $con = null;
            return ResponseHTTP::status200("Contraseña actualizada exitosamente.");
        } catch (\PDOException $e) {
            error_log('ClienteModel::validarTokenRecuperacion -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }
    /**
     * buscarPorMembresia($codigo) — Busca un cliente por código y obtiene su carrito.
     */
    final public static function buscarPorMembresia($codigo)
    {
        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_obtener_cliente_por_codigo(:codigo)");
            $stmt->execute([':codigo' => $codigo]);
            $cliente = $stmt->fetch(\PDO::FETCH_ASSOC);
            $stmt->closeCursor();

            if (!$cliente) {
                $con = null;
                return ResponseHTTP::status404("Cliente no encontrado.");
            }

            if ($cliente['estado'] !== 'activo') {
                $con = null;
                return ResponseHTTP::status400("El cliente no está activo.");
            }

            // Obtener su carrito usando el modelo CarritoModel
            $carrito = CarritoModel::verCarrito($cliente['id_cliente']);

            $cliente['carrito'] = $carrito;
            $con = null;
            return ResponseHTTP::status200($cliente);

        } catch (\PDOException $e) {
            error_log('ClienteModel::buscarPorMembresia -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }

    /**
     * infoPerfil($id) — Devuelve la información completa del perfil de cliente.
     * SP: sp_obtener_perfil_cliente
     */
    final public static function infoPerfil($id)
    {
        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_obtener_perfil_cliente(:id)");
            $stmt->execute([':id' => (int)$id]);
            $res = $stmt->fetch(\PDO::FETCH_ASSOC);
            $con = null;
            if (!$res) {
                return ResponseHTTP::status404('Cliente no encontrado.');
            }
            return ResponseHTTP::status200($res);
        } catch (\PDOException $e) {
            error_log('ClienteModel::infoPerfil -> ' . $e);
            $con = null;
            die(json_encode(ResponseHTTP::status500()));
        }
    }
}
