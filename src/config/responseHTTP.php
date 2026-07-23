<?php
namespace App\Config; //este sera nuestro espacio de nombres

class ResponseHTTP{
    //definimos una array llamado mensaje que sera un array asociativo (JSON) para nuestros mensajes
    public static $mensaje = array(
        'status' => '',
        'message' => '',
        'data' => '', 
        'date' => ''
    );

    //creamos nuestro primer codigo de estado http

    final public static function status200($res){
        http_response_code(200); //funcion de php que permite cambiar el codigo de estado http
        self::$mensaje['status'] = 'OK';
        self::$mensaje['message'] = $res; //la variable res es el mensaje/respuesta que proviene del usuario
        self::$mensaje['date'] = date('Y-m-d H:i:s'); //agregamos la fecha actual al mensaje
        return self::$mensaje;
    }

    final public static function status201($res = 'Recurso creado exitosamente!'){
        http_response_code(201);
        self::$mensaje['status'] = 'OK';
        self::$mensaje['message'] = $res; //la variable res es el mensaje
        self::$mensaje['date'] = date('Y-m-d H:i:s'); //agregamos la fecha actual al mensaje
        return self::$mensaje;
    }

    final public static function status400($res){
        http_response_code(400);
        self::$mensaje['status'] = 'ERROR';
        self::$mensaje['message'] = $res; //la variable res es el mensaje
        self::$mensaje['date'] = date('Y-m-d H:i:s'); //agregamos la fecha actual al mensaje
        return self::$mensaje;
    }

    final public static function status401($str){
        $res = 'No tiene privilegios para acceder al recurso! '.$str;
        http_response_code(401);
        self::$mensaje['status'] = 'ERROR';
        self::$mensaje['message'] = $res; //la variable res es el mensaje
        self::$mensaje['date'] = date('Y-m-d H:i:s'); //agregamos la fecha actual al mensaje
        return self::$mensaje;
    }

    final public static function status404($res){
        //$res = 'No existe  el recurso solicitado!';
        http_response_code(404);
        self::$mensaje['status'] = 'ERROR';
        self::$mensaje['message'] = $res; //la variable res es el mensaje
        self::$mensaje['date'] = date('Y-m-d H:i:s'); //agregamos la fecha actual al mensaje
        return self::$mensaje;
    }

    final public static function status500(){
        $res = 'Se ha producido un error en el servidor!';
        http_response_code(500);
        self::$mensaje['status'] = 'ERROR';
        self::$mensaje['message'] = $res; //la variable res es el mensaje
        self::$mensaje['date'] = date('Y-m-d H:i:s'); //agregamos la fecha actual al mensaje
        return self::$mensaje;
    }
}