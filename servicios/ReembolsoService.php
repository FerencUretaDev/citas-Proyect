<?php

require_once __DIR__ . '/MercadoPagoService.php';

// Reglas puras: no ejecutan solicitudes HTTP ni escrituras en MySQL.
function idValidoReembolso($id): bool {
    return is_string($id) && preg_match('/\A[A-Za-z0-9_-]{1,100}\z/D', $id) === 1;
}

// Clave distinta de la de creacion/cancelacion; estable por orden de pago.
// Se persistira antes de habilitar el envio de una devolucion.
function claveReembolsoTotal(array $pago): string {
    $orden = $pago['id_orden_mp'] ?? null;
    $clave = $pago['clave_idempotencia'] ?? null;
    if (($pago['ambiente'] ?? null) !== 'test' || ($pago['proveedor'] ?? null) !== 'mercadopago'
        || !mpIdPrueba($orden) || !is_string($clave) || !preg_match('/\A[A-Za-z0-9_-]{1,64}\z/D', $clave)) {
        throw new DomainException('Pago de prueba no verificable.');
    }
    $hex = substr(hash('sha256', 'reembolso-total-v1:' . $orden . ':' . $clave), 0, 32);
    $hex[12] = '5';
    $hex[16] = dechex((hexdec($hex[16]) & 3) | 8);
    return substr($hex,0,8).'-'.substr($hex,8,4).'-'.substr($hex,12,4).'-'.substr($hex,16,4).'-'.substr($hex,20,12);
}

// Politica conservadora: solo una devolucion total de la transaccion registrada.
// Las devoluciones parciales, multiples, pendientes o ambiguas requieren revision.
// Recibe la respuesta de GET de una orden; no la respuesta reducida del POST.
function idReembolsoTotalConfirmado(array $orden, array $pago): ?string {
    if (($pago['ambiente'] ?? null) !== 'test' || ($pago['proveedor'] ?? null) !== 'mercadopago'
        || !mpIdPrueba($pago['id_orden_mp'] ?? null) || !mpCoincideOrden($orden, $pago)
        || !idValidoReembolso($pago['id_pago_mp'] ?? null)
        || ($orden['status'] ?? null) !== 'refunded' || ($orden['status_detail'] ?? null) !== 'refunded') {
        return null;
    }
    $tx = $orden['transactions'] ?? null;
    if (!is_array($tx) || (array_key_exists('chargebacks', $tx) && $tx['chargebacks'] !== [])) return null;
    $refunds = $tx['refunds'] ?? null;
    if (!is_array($refunds) || !array_is_list($refunds) || count($refunds) !== 1 || !is_array($refunds[0])) return null;
    $r = $refunds[0];
    $monto = mpMontoCentavos($pago['monto'] ?? null);
    if ($monto === null || $monto <= 0 || !idValidoReembolso($r['id'] ?? null)
        || ($r['transaction_id'] ?? null) !== $pago['id_pago_mp']
        || ($r['status'] ?? null) !== 'processed' || mpMontoCentavos($r['amount'] ?? null) !== $monto) return null;
    return $r['id'];
}

// No cancela citas ni habilita una nueva reserva; solo clasifica la consulta.
function clasificarReembolsoConsultado(array $orden, array $pago, array $cita): ?array {
    if (($orden['status'] ?? null) === 'refunded') {
        if (idReembolsoTotalConfirmado($orden, $pago) !== null) {
            if (($cita['estado'] ?? null) === 'cancelada') {
                return ['reembolsado', 'Devolucion total verificada con Mercado Pago.'];
            }
            return ['reembolsado', 'Devolucion total verificada. La cita requiere resolucion administrativa.'];
        }
        return [($pago['estado'] ?? null) === 'reembolsado' ? 'reembolsado' : 'revision', 'No se pudo verificar la devolucion total. Requiere revision administrativa.'];
    }
    // No permitir que una consulta discrepante reactive un pago ya devuelto.
    if (($pago['estado'] ?? null) === 'reembolsado') {
        return ['reembolsado', 'El proveedor informa un estado distinto de la devolucion anterior. Requiere revision.'];
    }
    $tx = $orden['transactions'] ?? null;
    if (($orden['status_detail'] ?? null) === 'partially_refunded'
        || (is_array($tx) && array_key_exists('refunds', $tx) && $tx['refunds'] !== [])) {
        return ['revision', 'Devolucion parcial, pendiente o inconsistente. Requiere revision administrativa.'];
    }
    return null;
}
