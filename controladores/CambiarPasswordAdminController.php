<?php
if (!defined('ENTRADA_PASSWORD_ADMIN')) { http_response_code(403); exit; }
require_once dirname(__DIR__).'/middlewares/SeguridadSesion.php';
iniciarSesionSegura();
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
require_once dirname(__DIR__).'/servicios/CambiarPasswordAdminService.php';
require_once dirname(__DIR__).'/servicios/AuditoriaService.php';
$identidad = identidadPasswordAdmin($_SESSION);
if ($identidad === null) { http_response_code(403); exit('Acceso reservado al administrador.'); }
$metodo = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($metodo,['GET','POST'],true)) { header('Allow: GET, POST'); http_response_code(405); exit; }
$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
if (!is_string($_SESSION['csrf_password_admin']??null)) $_SESSION['csrf_password_admin']=bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf_password_admin'];
$error = '';
if ($metodo==='POST') {
    $token=$_POST['csrf_token']??null;
    if (!is_string($token)||!hash_equals($csrf,$token)) { http_response_code(403); exit('Solicitud no válida.'); }
    try {
        require_once dirname(__DIR__).'/servicios/LimiteRegistroPacienteService.php';
        $dir=dirname(directorioLimiteRegistroPaciente()).'/cambiar-password-admin';
        if (!permitirIntentoRegistroPaciente($dir,(string)($_SERVER['REMOTE_ADDR']??''))) {
            http_response_code(429); header('Retry-After: 900');
            $error='Demasiados intentos. Inténtalo en 15 minutos.';
        } else {
            require dirname(__DIR__).'/config/Conexion.php';
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            $error=cambiarPasswordAdmin($conexion,$_SESSION,$_POST);
            auditar($conexion,'seguridad','cambiar_password_admin',$error===null?'exitoso':'fallido','usuario',$identidad[0]);
            if ($error===null) {
                // Todas las sesiones anteriores quedan invalidadas por version_sesion.
                $_SESSION=[];
                if (ini_get('session.use_cookies')) {
                    $p=session_get_cookie_params();
                    setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']);
                }
                session_destroy();
                header('Location: index.php',true,303);
                exit;
            }
            http_response_code(422);
        }
    } catch (Throwable $e) {
        error_log('Cambio password admin: '.get_class($e).' / '.$e->getCode());
        http_response_code(503); $error='No se pudo completar la operación. Inténtalo de nuevo.';
    }
}
$paginaActiva='cambiar_password_admin';
$vistaPasswordAdmin=true;
require dirname(__DIR__).'/vistas/cambiar_password_admin.php';
