<?php
if (PHP_SAPI!=='cli') { http_response_code(403); exit; }
require_once dirname(__DIR__).'/servicios/CambiarPasswordAdminService.php';
function comprobar($ok,$nombre) { if (!$ok) throw new RuntimeException('Fallo: '.$nombre); echo 'OK: '.$nombre.PHP_EOL; }
$a='Anterior!1234'; $n='NuevaClave!5678';
$s=['id'=>1,'rol'=>2,'version_sesion'=>1];
comprobar(identidadPasswordAdmin($s)===[1,1],'Administrador autorizado');
foreach ([0,1,null] as $rol) comprobar(identidadPasswordAdmin(array_replace($s,['rol'=>$rol]))===null,'Rol no autorizado');
comprobar(identidadPasswordAdmin(array_replace($s,['id'=>[1]]))===null,'ID manipulado rechazado');
comprobar(identidadPasswordAdmin(array_replace($s,['version_sesion'=>0]))===null,'Version invalida');
comprobar(validarNuevaPasswordAdmin($a,$n,$n)===null,'Password valida');
foreach (['Corta!1','sinmayuscula!123','SINMINUSCULA!123','SinNumeros!Abc','SinSimbolo1234',str_repeat('A',73),'Aa1!'.str_repeat('é',40),"Aa1!abcdefgh\0"] as $mala)
    comprobar(validarNuevaPasswordAdmin($a,$mala,$mala)!==null,'Password invalida rechazada');
comprobar(validarNuevaPasswordAdmin($a,$n,$a)!==null,'Confirmacion diferente');
comprobar(validarNuevaPasswordAdmin($a,$a,$a)!==null,'Password anterior rechazada');
comprobar(validarNuevaPasswordAdmin([], $n,$n)!==null,'Entrada array rechazada');
echo "TOTAL: 18/18 reglas superadas".PHP_EOL;
if (!in_array('--integracion',$argv,true)) exit;
// Solo tablas TEMPORARY en conexion local independiente; nunca usar config/Conexion.php.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$c=parse_ini_file('C:/xampp/private/config/reportes.ini',false,INI_SCANNER_RAW);
if (!is_array($c)||!in_array($c['DB_HOST']??'', ['localhost','127.0.0.1'],true)||($c['DB_NAME']??'')!=='sistema') throw new RuntimeException('Solo XAMPP local.');
$db=new mysqli('127.0.0.1',$c['DB_USER'],$c['DB_PASSWORD'],'sistema',(int)($c['DB_PORT']??3306));
try {
    $db->query('CREATE TEMPORARY TABLE usuarios(id INT PRIMARY KEY,rol INT,password VARCHAR(255),version_sesion INT UNSIGNED) ENGINE=InnoDB');
    $db->query('CREATE TEMPORARY TABLE tokens_cuenta(usuario_id INT,finalidad VARCHAR(30),fecha_uso DATETIME NULL,fecha_revocacion DATETIME NULL) ENGINE=InnoDB');
    $hash=password_hash($a,PASSWORD_DEFAULT);
    $stmt=$db->prepare('INSERT INTO usuarios VALUES (1,2,?,1),(2,0,?,1),(3,2,?,1)');
    $stmt->bind_param('sss',$hash,$hash,$hash); $stmt->execute(); $stmt->close();
    $db->query("INSERT INTO tokens_cuenta VALUES (1,'recuperar_password',NULL,NULL),(3,'recuperar_password',NULL,NULL)");
    $d=['actual'=>$a,'nueva'=>$n,'confirmacion'=>$n,'id'=>3];
    comprobar(cambiarPasswordAdmin($db,$s,array_replace($d,['actual'=>'Incorrecta!123']))!==null,'Actual incorrecta');
    comprobar(cuentaPasswordAdminDAO($db,1)['password']===$hash,'Sin cambios ante error');
    comprobar(cambiarPasswordAdmin($db,array_replace($s,['id'=>2]),$d)!==null,'Rol real de BD comprobado');
    comprobar(cambiarPasswordAdmin($db,$s,$d)===null,'Cambio de cuenta propia');
    $cuenta=cuentaPasswordAdminDAO($db,1);
    comprobar(password_verify($n,$cuenta['password'])&&!password_verify($a,$cuenta['password']),'Hash nuevo y anterior invalido');
    comprobar((int)$cuenta['version_sesion']===2,'Version incrementada');
    comprobar(cambiarPasswordAdmin($db,$s,$d)!==null,'Sesion obsoleta rechazada');
    comprobar(!actualizarPasswordAdminDAO($db,1,1,$hash,$hash),'Actualizacion obsoleta rechazada');
    comprobar(cuentaPasswordAdminDAO($db,3)['password']===$hash,'Otro administrador intacto');
    $r=$db->query('SELECT usuario_id,fecha_revocacion FROM tokens_cuenta ORDER BY usuario_id')->fetch_all(MYSQLI_ASSOC);
    comprobar($r[0]['fecha_revocacion']!==null&&$r[1]['fecha_revocacion']===null,'Solo tokens propios revocados');
    echo 'TOTAL: 10/10 pruebas MySQL temporales superadas'.PHP_EOL;
} finally { $db->close(); }
