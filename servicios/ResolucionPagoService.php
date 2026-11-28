
<?php

require_once __DIR__ . '/MercadoPagoService.php';
require_once dirname(__DIR__) . '/repositorios/PagoDAO.php';
require_once dirname(__DIR__) . '/repositorios/ResolucionPagoDAO.php';

/**
 * Verifica que un pago en revisión corresponda
 * a una operación acreditada en Mercado Pago.
 *
 * No modifica pagos, citas ni historias clínicas.
 */
function verificarPagoEnRevision(
    mysqli $db,
    int $citaId
): array {

    if ($citaId <= 0) {
        throw new DomainException('Cita inválida.');
    }

    $cita = citaPagoDAO($db, $citaId);

    if (!$cita) {
        throw new DomainException('Cita no encontrada.');
    }

    $pago = pagoCitaDAO($db, $citaId);

    if (!$pago) {
        throw new DomainException('No existe pago asociado.');
    }

    if ($pago['estado'] !== 'revision') {
        throw new DomainException(
            'El pago no está en revisión.'
        );
    }

    if (
        $pago['proveedor'] !== 'mercadopago' ||
        $pago['ambiente'] !== 'test'
    ) {
        throw new DomainException(
            'El pago no corresponde al ambiente de prueba.'
        );
    }

    if (empty($pago['id_orden_mp'])) {
        throw new DomainException(
            'No existe una orden verificable.'
        );
    }

    // Consultar la operación directamente al proveedor.
    $orden = mpConsultarOrden(
        $pago['id_orden_mp']
    );

    if (
        !mpCoincideOrden($orden, $pago) ||
        !mpPagoAcreditado($orden, $pago)
    ) {
        throw new DomainException(
            'No se pudo confirmar la acreditación del pago.'
        );
    }

    return [
        'cita_id' => $citaId,
        'pago_id' => (int) $pago['id'],
        'estado_cita' => $cita['estado'],
        'estado_pago' => $pago['estado'],
        'acreditado' => true,
        'requiere_resolucion' => true
    ];
}
