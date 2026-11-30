<?php
// Pruebas aisladas: no abren la base de datos ni llaman a Mercado Pago.
require_once dirname(__DIR__).'/servicios/MercadoPagoService.php';
require_once dirname(__DIR__).'/repositorios/PagoDAO.php';
$total=0;
function comprobarRetorno(bool $ok,string $mensaje): void {
    global $total;
    if(!$ok) throw new RuntimeException($mensaje);
    $total++;
    echo 'OK: '.$mensaje.PHP_EOL;
}
$ref=nuevaReferenciaPagoDAO();
comprobarRetorno(strlen($ref)===42&&preg_match('/\Acita-test-r1[0-9a-f]{30}\z/D',$ref)===1,'Referencia nueva de longitud compatible');
comprobarRetorno($ref!==nuevaReferenciaPagoDAO(),'Referencias distintas');
$p=['cita_id'=>42,'monto'=>'50.00','referencia_externa'=>$ref,'clave_idempotencia'=>'clave-original'];
$payload=mpPayloadOrden($p,true);
$url='https://sistemacitasmedicas.alwaysdata.net/pago_cita.php?id=42&retorno_mp=1';
foreach(['success_url','failure_url','pending_url'] as $campo){
    comprobarRetorno(($payload['config']['online'][$campo]??null)===$url,'URL de retorno: '.$campo);
}
comprobarRetorno($payload['config']['online']['auto_return']==='all','Retorno automatico para los tres estados');
comprobarRetorno($payload===mpPayloadOrden($p,true),'Payload estable para reintentos');
comprobarRetorno($payload===mpPayloadOrden(array_replace($p,['cita_id'=>'42']),true),'ID de MySQL como texto');
$otro=mpPayloadOrden(array_replace($p,['cita_id'=>43]),true);
comprobarRetorno($otro['config']['online']['success_url']!==$url,'Retorno a la cita correcta');
$_SERVER['HTTP_HOST']='malicioso.example';
$_GET=['id'=>999,'retorno_mp'=>'1','status'=>'approved','success_url'=>'https://malicioso.example'];
comprobarRetorno(mpPayloadOrden($p,true)===$payload,'No confia en Host ni parametros del cliente');
$base=['type'=>'online','processing_mode'=>'manual','total_amount'=>'50.00','external_reference'=>$ref,'payer'=>['email'=>'prueba@example.com'],'items'=>[['title'=>'Servicio de prueba','unit_price'=>'50.00','quantity'=>1]]];
comprobarRetorno(mpPayloadOrden($p,false)===$base,'XAMPP no redirige a otra base');
$sinConfig=$payload;unset($sinConfig['config']);
comprobarRetorno($sinConfig===$base,'Importe, referencia y datos originales intactos');
$vieja='cita-test-'.str_repeat('a',32);
$pViejo=array_replace($p,['referencia_externa'=>$vieja]);
comprobarRetorno(mpPayloadOrden($pViejo,true)===array_replace($base,['external_reference'=>$vieja]),'Orden anterior conserva payload original');
foreach([0,-1,'1&otro=1','https://malicioso.example',[],true,null,'1.5'] as $id){
    $rechazado=false;
    try {mpPayloadOrden(array_replace($p,['cita_id'=>$id]),true);}catch(RuntimeException $e){$rechazado=true;}
    comprobarRetorno($rechazado,'Rechaza ID de cita invalido: '.get_debug_type($id));
}
comprobarRetorno(!array_key_exists('config',mpPayloadOrden(array_replace($p,['referencia_externa'=>'cita-test-r1incorrecta']),true)),'No aplica retorno a referencia sin formato nuevo');
echo 'TOTAL: '.$total.'/'.$total.' pruebas de retorno superadas'.PHP_EOL;
