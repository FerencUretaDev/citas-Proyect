<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once dirname(__DIR__).'/servicios/UsuarioService.php';
require_once dirname(__DIR__).'/servicios/RegistroPacienteService.php';
$total = $ok = 0;
function comprobarFicha(bool $cond, string $nombre): void {
    global $total, $ok;
    $total++;
    if ($cond) $ok++;
    echo ($cond ? 'OK: ' : 'ERROR: ').$nombre.PHP_EOL;
}
foreach (['987654321','900000000'] as $v) comprobarFicha(celularPeruanoValido($v), 'Celular valido');
foreach (['','98765432','9876543210','98765ABCD','123456789',' 987654321','987654321 ',"987654321\n",'+51987654321','９８７６５４３２１',null,987654321,[]] as $v) comprobarFicha(!celularPeruanoValido($v), 'Celular invalido');
comprobarFicha(apellidosDirectorioValidos('De la Cruz','Muñoz'), 'Apellidos compuestos y tildes');
foreach ([['Perez',''],['','Lopez'],['Perez','123'],['Perez',str_repeat('a',100)]] as [$a,$b]) comprobarFicha(!apellidosDirectorioValidos($a,$b),'Apellidos invalidos');
comprobarFicha(sugerirApellidosDirectorio('Perez Lopez') === ['Perez','Lopez'],'Sugerencia simple');
comprobarFicha(sugerirApellidosDirectorio('De la Cruz Lopez') === ['',''],'No adivinar compuestos');
comprobarFicha(cmpDirectorioValido('001234'),'CMP no vacio');
foreach (['','  ',str_repeat('1',31),"123\n",null,[]] as $v) comprobarFicha(!cmpDirectorioValido($v),'CMP invalido');
comprobarFicha(horarioDoctorValido('08:00','17:00','12:00','13:00'),'Horario valido');
foreach ([['08:00','17:00','',''],['08:00','17:00','12:00',''],['08:00','17:00','','13:00'],['08:00','17:00','13:00','12:00'],['08:00','17:00','07:00','09:00'],['08:00','17:00','16:00','18:00'],['08:00','17:00','08:00','17:00'],['08:00','17:00','12:00','12:00'],['17:00','08:00','12:00','13:00'],['08:00','17:00','25:00','26:00']] as $h) comprobarFicha(!horarioDoctorValido(...$h),'Horario invalido');
$d=['dni'=>'12345678','nombres'=>'Ana','primer_apellido'=>'Perez','segundo_apellido'=>'Lopez','fecha_nacimiento'=>'2000-01-01','sexo'=>'F','telefono'=>'987654321','correo'=>'prueba@example.invalid','direccion'=>'','acepta_privacidad'=>'1','password'=>'Prueba!123','confirmar_password'=>'Prueba!123'];
comprobarFicha(validarRegistroPaciente($d)['telefono'] === $d['telefono'],'Autorregistro valido');
foreach ([['segundo_apellido',''],['segundo_apellido',[]],['telefono',''],['telefono','98765432A'],['telefono',' 987654321'],['telefono',[]]] as [$k,$v]) {
    try { validarRegistroPaciente(array_replace($d,[$k=>$v])); comprobarFicha(false,'Autorregistro invalido'); }
    catch (DomainException $e) { comprobarFicha(true,'Autorregistro invalido'); }
}
echo "TOTAL: $ok/$total pruebas superadas".PHP_EOL;
exit($ok === $total ? 0 : 1);
