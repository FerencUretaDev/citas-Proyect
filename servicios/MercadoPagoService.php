<?php
// Solo pruebas. No imprimir token ni respuesta completa (puede contener datos privados).
function configuracionMercadoPago(): array {
    $ruta = getenv('MP_CONFIG_FILE') ?: (
    PHP_OS_FAMILY === 'Windows'
        ? 'C:/xampp/private/config/mercadopago.ini'
        : '/home/sistemacitasmedicas/private/config/mercadopago.ini'
	);
    if (!is_readable($ruta)) throw new RuntimeException('Configuración de pago no disponible.');
    $c=parse_ini_file($ruta,false,INI_SCANNER_RAW);
    if (!is_array($c)||($c['MP_ENVIRONMENT']??'')!=='test'||($c['MP_CURRENCY']??'')!=='PEN'||empty($c['MP_ACCESS_TOKEN'])||str_contains($c['MP_ACCESS_TOKEN'],'PEGA_AQUI')||!extension_loaded('curl')) throw new RuntimeException('Configuración de prueba inválida.');
    return $c;
}
function mpRequest(string $method,string $path,?array $body=null,?string $key=null): array {
    $c=configuracionMercadoPago();
    $headers=['Authorization: Bearer '.trim($c['MP_ACCESS_TOKEN']),'Accept: application/json','Content-Type: application/json'];
    if($key!==null)$headers[]='X-Idempotency-Key: '.$key;
    $ch=curl_init('https://api.mercadopago.com/v1/orders'.$path);
    curl_setopt_array($ch,[CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>$headers,CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15]);
    if($body!==null)curl_setopt($ch,CURLOPT_POSTFIELDS,json_encode($body,JSON_THROW_ON_ERROR));
    try {$r=curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_HTTP_CODE);} finally {unset($ch);}
    if($r===false||!in_array($code,[200,201],true)){error_log('Mercado Pago HTTP '.(int)$code);throw new RuntimeException('No se pudo obtener una respuesta válida de Mercado Pago.');}
    $d=json_decode($r,true,512,JSON_THROW_ON_ERROR); if(!is_array($d))throw new RuntimeException('Respuesta inválida.');return $d;
}
function mpIdPrueba($id): bool {return is_string($id)&&preg_match('/^ORDTST[A-Z0-9]{10,90}$/D',$id)===1;}
function mpUrlCheckout($url): ?string {
    if(!is_string($url)||preg_match('/[\r\n]/',$url))return null;
    $u=parse_url($url);
    return $u&&($u['scheme']??'')==='https'&&($u['host']??'')==='www.mercadopago.com.pe'&&!isset($u['user'])&&!isset($u['pass'])&&!isset($u['port'])&&str_starts_with($u['path']??'','/checkout/')?$url:null;
}
function mpMontoCentavos($n): ?int {
    if(!is_string($n)&&!is_int($n))return null;
    if(!preg_match('/^(\d{1,8})(?:\.(\d{1,2}))?$/D',(string)$n,$m))return null;
    return ((int)$m[1])*100+(int)str_pad($m[2]??'',2,'0');
}
function mpCoincideOrden(array $d,array $p): bool {
    $monto=mpMontoCentavos($p['monto']??null);
    $referencia=$p['referencia_externa']??null;
    return $monto!==null && $monto>0 && is_string($referencia) && trim($referencia)!==''
        && array_key_exists('id_orden_mp',$p) && mpIdPrueba($d['id']??null)
        && ($p['id_orden_mp']===null||$p['id_orden_mp']===$d['id'])
        && ($d['external_reference']??null)===$referencia
        && ($d['currency']??null)==='PEN' && ($p['moneda']??null)==='PEN'
        && mpMontoCentavos($d['total_amount']??null)===$monto;
}
function mpPayloadOrden(array $p, bool $retornoWeb): array {
    // No transmitir identidad, especialidad, motivo o diagnóstico.
    $payload=['type'=>'online','processing_mode'=>'manual','total_amount'=>(string)$p['monto'],'external_reference'=>$p['referencia_externa'],'payer'=>['email'=>'prueba@example.com'],'items'=>[['title'=>'Servicio de prueba','unit_price'=>(string)$p['monto'],'quantity'=>1]]];
    // Solo las reservas con referencia nueva cambian el payload: los reintentos
    // de una solicitud anterior conservan exactamente el cuerpo original y su clave.
    if ($retornoWeb && preg_match('/\Acita-test-r1[0-9a-f]{30}\z/D', $p['referencia_externa']) === 1) {
        $id=$p['cita_id']??null;
        $cita=(is_string($id)||is_int($id))?filter_var($id,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]):false;
        if ($cita===false) throw new RuntimeException('Cita de retorno no válida.');
        // Destino fijo y HTTPS: nunca construirlo desde Host, Referer o parámetros del cliente.
        $url='https://sistemacitasmedicas.alwaysdata.net/pago_cita.php?id='.$cita.'&retorno_mp=1';
        $payload['config']=['online'=>['success_url'=>$url,'failure_url'=>$url,'pending_url'=>$url,'auto_return'=>'all']];
    }
    return $payload;
}
function mpCrearOrden(array $p): array {
    // XAMPP tiene otra base de datos: no enviar sus usuarios a AlwaysData.
    return mpRequest('POST','',mpPayloadOrden($p,PHP_OS_FAMILY !== 'Windows'),$p['clave_idempotencia']);
}
function mpConsultarOrden(string $id): array {if(!mpIdPrueba($id))throw new RuntimeException('Orden no es de prueba.');return mpRequest('GET','/'.rawurlencode($id));}
function mpOrdenCancelable(array $orden): bool {
    return in_array($orden['status']??null,['created','action_required'],true);
}
// UUID determinista: distinto del de creación y estable para todos los reintentos.
function mpClaveCancelacion(string $key): string {
    $hex=substr(hash('sha256','cancel-'.$key),0,32);
    $hex[12]='5';
    $hex[16]=dechex((hexdec($hex[16])&3)|8);
    return substr($hex,0,8).'-'.substr($hex,8,4).'-'.substr($hex,12,4).'-'.substr($hex,16,4).'-'.substr($hex,20,12);
}
function mpCancelarOrden(string $id,string $key): void {if(!mpIdPrueba($id))throw new RuntimeException('Orden no es de prueba.');mpRequest('POST','/'.rawurlencode($id).'/cancel',null,mpClaveCancelacion($key));}

// El sistema admite una sola transaccion acreditada por cita.
// Una respuesta incompleta o ambigua requiere revision, nunca aprobacion.
function mpIdPagoAcreditado(array $d,array $p): ?string {
    if (!mpCoincideOrden($d,$p) || ($d['status']??null)!=='processed'
        || ($d['status_detail']??null)!=='accredited'
        || mpMontoCentavos($d['total_paid_amount']??null)!==mpMontoCentavos($p['monto'])) {
        return null;
    }
    $transacciones=$d['transactions']??null;
    if (!is_array($transacciones)) return null;
    $pagos=$transacciones['payments']??null;
    if (!is_array($pagos) || !array_is_list($pagos)) return null;
    // No acreditar automaticamente si existen devoluciones o contracargos.
    foreach (['refunds','chargebacks'] as $campo) {
        if (array_key_exists($campo,$transacciones) && $transacciones[$campo]!==[]) return null;
    }
    $id=null;
    foreach ($pagos as $item) {
        if (!is_array($item)) return null;
        if (($item['status']??null)!=='processed' || ($item['status_detail']??null)!=='accredited') continue;
        $candidato=$item['id']??null;
        if (is_int($candidato) && $candidato>0) $candidato=(string)$candidato;
        if ($id!==null || !is_string($candidato) || !preg_match('/\A[A-Za-z0-9_-]{1,100}\z/D',$candidato)
            || mpMontoCentavos($item['paid_amount']??null)!==mpMontoCentavos($p['monto'])) return null;
        $id=$candidato;
    }
    $previo=$p['id_pago_mp']??null;
    if ($id===null || ($previo!==null && $previo!==$id)) return null;
    return $id;
}

function mpPagoAcreditado(array $d,array $p): bool {
    return mpIdPagoAcreditado($d,$p)!==null;
}
