<?php
require_once dirname(__DIR__).'/servicios/MercadoPagoService.php';
function comprobarPagoTest(bool $ok,string $msg): void {if(!$ok)throw new RuntimeException($msg);}
$p=['id_orden_mp'=>'ORDTST1234567890ABC','referencia_externa'=>'test-ref','moneda'=>'PEN','monto'=>'50.00'];
$d=['id'=>$p['id_orden_mp'],'external_reference'=>'test-ref','currency'=>'PEN','total_amount'=>'50.00','total_paid_amount'=>'50.00','status'=>'processed','status_detail'=>'accredited','transactions'=>['payments'=>[['id'=>'PAYTEST1234567890','status'=>'processed','status_detail'=>'accredited','paid_amount'=>'50.00']]]];
comprobarPagoTest(mpPagoAcreditado($d,$p),'No reconoce pago acreditado');
foreach(['id'=>'ORDPROD1234567890','external_reference'=>'otra-cita','currency'=>'USD','total_amount'=>'80.00','total_paid_amount'=>'49.99','status'=>'created','status_detail'=>'partially_refunded'] as $k=>$v) comprobarPagoTest(!mpPagoAcreditado(array_replace($d,[$k=>$v]),$p),'Aceptó un dato no válido: '.$k);
foreach(['https://evil.example/checkout/','https://www.mercadopago.com.pe@evil.example/checkout/','https://x@www.mercadopago.com.pe/checkout/','http://www.mercadopago.com.pe/checkout/'] as $url) comprobarPagoTest(mpUrlCheckout($url)===null,'URL externa aceptada');
comprobarPagoTest(mpUrlCheckout('https://www.mercadopago.com.pe/checkout/v1/redirect?order_id=ORDTST1234567890ABC&pref_id=abc')!==null,'URL válida rechazada');
comprobarPagoTest(mpMontoCentavos('80.00')===8000 && mpMontoCentavos('50.00')===5000,'Conversión decimal incorrecta');
foreach(['created','action_required','processing','processed','canceled','failed','refunded','expired',null] as $status) {
    comprobarPagoTest(mpOrdenCancelable(['status'=>$status])===in_array($status,['created','action_required'],true),'Estado de cancelación incorrecto');
}
$clave='e118d5f0-4c1d-4b48-9920-7dd999b69a41';
$cancel=mpClaveCancelacion($clave);
comprobarPagoTest(preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-5[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/D',$cancel)===1,'UUID de cancelación inválido');
comprobarPagoTest($cancel!==$clave&&$cancel===mpClaveCancelacion($clave)&&$cancel!==mpClaveCancelacion('otra-clave'),'Clave de cancelación no estable o no diferenciada');
comprobarPagoTest(mpIdPagoAcreditado($d,$p)==='PAYTEST1234567890','ID de pago incorrecto');
echo "OK: Identificador acreditado\n";
$casos=[
    'Sin transacciones'=>function($x){unset($x['transactions']);return $x;},
    'Sin identificador'=>function($x){unset($x['transactions']['payments'][0]['id']);return $x;},
    'ID invalido'=>function($x){$x['transactions']['payments'][0]['id']=' ';return $x;},
    'Monto individual incorrecto'=>function($x){$x['transactions']['payments'][0]['paid_amount']='49.99';return $x;},
    'Transaccion pendiente'=>function($x){$x['transactions']['payments'][0]['status']='processing';return $x;},
    'Dos transacciones acreditadas'=>function($x){$x['transactions']['payments'][]=$x['transactions']['payments'][0];return $x;},
    'Transacciones malformadas'=>function($x){$x['transactions']['payments']=[null];return $x;},
    'Devolucion existente'=>function($x){$x['transactions']['refunds']=[['id'=>'REFTEST1']];return $x;},
    'Contracargo existente'=>function($x){$x['transactions']['chargebacks']=[['id'=>'CBKTEST1']];return $x;},
];
foreach($casos as $nombre=>$mutar){
    comprobarPagoTest(!mpPagoAcreditado($mutar($d),$p),'Aceptó: '.$nombre);
    echo 'OK: Rechaza '.$nombre.PHP_EOL;
}
comprobarPagoTest(!mpPagoAcreditado($d,$p+['id_pago_mp'=>'PAYOTRO']),'Aceptó un ID diferente al registrado');
echo "OK: Rechaza identificador diferente del registrado\n";
comprobarPagoTest(mpPagoAcreditado($d,$p+['id_pago_mp'=>'PAYTEST1234567890']),'Rechazó la misma transacción');
echo "OK: Reconsulta de la misma transaccion\n";
comprobarPagoTest(!mpCoincideOrden(array_replace($d,['external_reference'=>'']),array_replace($p,['referencia_externa'=>''])),'Aceptó referencia vacía');
echo "OK: Rechaza referencia vacia\n";
echo "Pruebas aisladas de verificación y cancelación de pagos: OK\n";
