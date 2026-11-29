<?php
require_once dirname(__DIR__) . '/servicios/ResolucionPagoService.php';

function comprobarRevision(string $nombre, callable $fn, bool $rechazo = false): void {
    try { $fn(); }
    catch (DomainException $e) {
        if (!$rechazo) throw $e;
        echo "OK: $nombre\n"; return;
    }
    if ($rechazo) throw new RuntimeException("No se rechazo: $nombre");
    echo "OK: $nombre\n";
}
$c = ['id'=>1,'estado'=>'pendiente'];
$p = ['id'=>2,'cita_id'=>1,'estado'=>'revision','proveedor'=>'mercadopago','ambiente'=>'test',
    'id_orden_mp'=>'ORDTST1234567890','id_pago_mp'=>'PAY123','referencia_externa'=>'ref-prueba',
    'moneda'=>'PEN','monto'=>'80.00'];
$m = 'Cambio de horario solicitado';
comprobarRevision('Administrador y pago en revision', fn()=>validarRevisionReprogramacion(2,1,$c,$p,$m));
comprobarRevision('Paciente rechazado', fn()=>validarRevisionReprogramacion(0,1,$c,$p,$m),true);
comprobarRevision('Doctor rechazado', fn()=>validarRevisionReprogramacion(1,1,$c,$p,$m),true);
comprobarRevision('Actor invalido', fn()=>validarRevisionReprogramacion(2,0,$c,$p,$m),true);
comprobarRevision('Motivo corto', fn()=>validarRevisionReprogramacion(2,1,$c,$p,'abc'),true);
comprobarRevision('Cita cancelada', fn()=>validarRevisionReprogramacion(2,1,array_replace($c,['estado'=>'cancelada']),$p,$m),true);
comprobarRevision('Cita atendida', fn()=>validarRevisionReprogramacion(2,1,array_replace($c,['estado'=>'atendida']),$p,$m),true);
comprobarRevision('Cita confirmada', fn()=>validarRevisionReprogramacion(2,1,array_replace($c,['estado'=>'confirmada']),$p,$m));
foreach (['cita_id'=>3,'estado'=>'aprobado','ambiente'=>'production','proveedor'=>'otro','id_orden_mp'=>null] as $k=>$v) {
    comprobarRevision('Rechaza '.$k, fn()=>validarRevisionReprogramacion(2,1,$c,array_replace($p,[$k=>$v]),$m),true);
}
$d=['id'=>$p['id_orden_mp'],'external_reference'=>$p['referencia_externa'],'currency'=>'PEN',
    'total_amount'=>'80.00','total_paid_amount'=>'80.00','status'=>'processed','status_detail'=>'accredited',
    'transactions'=>['payments'=>[['id'=>'PAY123','status'=>'processed','status_detail'=>'accredited','paid_amount'=>'80.00']]]];
comprobarRevision('Acreditacion coincide', function()use($d,$p){if(idPagoRevisionReprogramacion($d,$p)!=='PAY123')throw new RuntimeException('ID inesperado');});
comprobarRevision('Importe no coincide', fn()=>idPagoRevisionReprogramacion(array_replace($d,['total_paid_amount'=>'79.00']),$p),true);
comprobarRevision('Pago no acreditado', fn()=>idPagoRevisionReprogramacion(array_replace($d,['status'=>'processing']),$p),true);
comprobarRevision('ID de pago no coincide', fn()=>idPagoRevisionReprogramacion($d,array_replace($p,['id_pago_mp'=>'PAY999'])),true);
echo "Reglas de resolucion: OK\n";
