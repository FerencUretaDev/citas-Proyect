<?php
require_once dirname(__DIR__) . '/servicios/ReembolsoService.php';
$n=0;
function comprobarReembolso(string $nombre,bool $ok): void {
    global $n;
    if (!$ok) throw new RuntimeException('FALLO: '.$nombre);
    $n++; echo 'OK: '.$nombre.PHP_EOL;
}
$p=['ambiente'=>'test','proveedor'=>'mercadopago','estado'=>'aprobado','id_orden_mp'=>'ORDTST1234567890','id_pago_mp'=>'PAYTEST1234567890','referencia_externa'=>'ref-prueba','moneda'=>'PEN','monto'=>'80.00','clave_idempotencia'=>'clave-prueba-01'];
$d=['id'=>$p['id_orden_mp'],'external_reference'=>$p['referencia_externa'],'currency'=>'PEN','total_amount'=>'80.00','status'=>'refunded','status_detail'=>'refunded','transactions'=>['refunds'=>[['id'=>'REFTEST1234567890','transaction_id'=>$p['id_pago_mp'],'amount'=>'80.00','status'=>'processed']]]];
comprobarReembolso('Devolucion total confirmada',idReembolsoTotalConfirmado($d,$p)==='REFTEST1234567890');
foreach (['id'=>'ORDTST9999999999','external_reference'=>'otra','currency'=>'USD','total_amount'=>'50.00','status'=>'processed','status_detail'=>'partially_refunded'] as $k=>$v) {
    comprobarReembolso('Rechaza orden: '.$k,idReembolsoTotalConfirmado(array_replace($d,[$k=>$v]),$p)===null);
}
foreach (['id'=>'','transaction_id'=>'PAYOTRO','amount'=>'79.99','status'=>'processing'] as $k=>$v) {
    $x=$d;$x['transactions']['refunds'][0][$k]=$v;
    comprobarReembolso('Rechaza devolucion: '.$k,idReembolsoTotalConfirmado($x,$p)===null);
}
foreach (['ambiente'=>'production','proveedor'=>'otro','id_pago_mp'=>null,'id_orden_mp'=>null] as $k=>$v) {
    comprobarReembolso('Rechaza pago: '.$k,idReembolsoTotalConfirmado($d,array_replace($p,[$k=>$v]))===null);
}
$x=$d;$x['transactions']['refunds']=[];
comprobarReembolso('Rechaza lista vacia',idReembolsoTotalConfirmado($x,$p)===null);
$x=$d;$x['transactions']['refunds'][]=$x['transactions']['refunds'][0];
comprobarReembolso('Rechaza devoluciones multiples',idReembolsoTotalConfirmado($x,$p)===null);
$x=$d;$x['transactions']['chargebacks']=[['id'=>'CBKTEST']];
comprobarReembolso('Rechaza contracargo',idReembolsoTotalConfirmado($x,$p)===null);
comprobarReembolso('Cita cancelada y devolucion confirmada',clasificarReembolsoConsultado($d,$p,['estado'=>'cancelada'])[0]==='reembolsado');
foreach (['pendiente','confirmada','atendida'] as $estado) {
    [$estadoFinanciero,$mensaje]=clasificarReembolsoConsultado($d,$p,['estado'=>$estado]);
    comprobarReembolso('Cita '.$estado.' conserva devolucion confirmada y requiere revision',$estadoFinanciero==='reembolsado' && str_contains($mensaje,'resolucion administrativa'));
}
comprobarReembolso('Devolucion incompleta no se confirma',clasificarReembolsoConsultado($x,$p,['estado'=>'cancelada'])[0]==='revision');
comprobarReembolso('Devolucion parcial requiere revision',clasificarReembolsoConsultado(array_replace($d,['status'=>'processed','status_detail'=>'partially_refunded']),$p,['estado'=>'confirmada'])[0]==='revision');
comprobarReembolso('Devolucion pendiente impide volver al flujo de cobro',clasificarReembolsoConsultado(array_replace($d,['status'=>'created']),$p,['estado'=>'pendiente'])[0]==='revision');
$previo=array_replace($p,['estado'=>'reembolsado']);
comprobarReembolso('No reactiva pago devuelto',clasificarReembolsoConsultado(array_replace($d,['status'=>'processed']),$previo,['estado'=>'cancelada'])[0]==='reembolsado');
comprobarReembolso('No degrada devolucion previa ante respuesta incompleta',clasificarReembolsoConsultado($x,$previo,['estado'=>'cancelada'])[0]==='reembolsado');
comprobarReembolso('Consulta ordinaria sin devolucion no cambia flujo',clasificarReembolsoConsultado(['status'=>'processed'],$p,['estado'=>'confirmada'])===null);
$k=claveReembolsoTotal($p);
comprobarReembolso('Clave UUID estable y diferenciada',preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-5[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/D',$k)===1 && $k===claveReembolsoTotal($p) && $k!==mpClaveCancelacion($p['clave_idempotencia']) && $k!==$p['clave_idempotencia']);
comprobarReembolso('Clave distinta para otra orden',$k!==claveReembolsoTotal(array_replace($p,['id_orden_mp'=>'ORDTST9999999999'])));
$rechazado=false;try {claveReembolsoTotal(array_replace($p,['ambiente'=>'production']));} catch (DomainException $e) {$rechazado=true;}
comprobarReembolso('Clave no disponible para produccion',$rechazado);
echo 'TOTAL: '.$n.'/'.$n.' reglas de reembolso superadas'.PHP_EOL;
