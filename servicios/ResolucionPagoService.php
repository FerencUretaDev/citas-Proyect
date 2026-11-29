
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

// Reglas de resolucion para una reprogramacion administrativa.
// No modifica la base ni consulta al proveedor.
function validarRevisionReprogramacion(int $rol, int $usuarioId, array $cita, ?array $pago, string $motivo): string {
    if ($rol !== 2 || $usuarioId <= 0) {
        throw new DomainException('Solo el administrador puede resolver este pago.', 403);
    }
    $motivo = trim($motivo);
    if (preg_match('/\A[^\p{C}]{10,300}\z/uD', $motivo) !== 1) {
        throw new DomainException('Indica un motivo de 10 a 300 caracteres, sin datos clinicos.', 400);
    }
    if (!in_array($cita['estado'] ?? null, ['pendiente', 'confirmada'], true)) {
        throw new DomainException('La cita no permite esta resolucion.', 409);
    }
    if (!$pago || (int)($pago['id'] ?? 0) < 1 || (int)($cita['id'] ?? 0) < 1
        || (int)($pago['cita_id'] ?? 0) !== (int)$cita['id']
        || ($pago['estado'] ?? null) !== 'revision'
        || ($pago['proveedor'] ?? null) !== 'mercadopago'
        || ($pago['ambiente'] ?? null) !== 'test'
        || !mpIdPrueba($pago['id_orden_mp'] ?? null)) {
        throw new DomainException('No existe un pago en revision verificable para esta cita.', 409);
    }
    return $motivo;
}

// Validacion pura de la respuesta del proveedor, reutilizable en pruebas.
function idPagoRevisionReprogramacion(array $orden, array $pago): string {
    $id = mpIdPagoAcreditado($orden, $pago);
    if ($id === null) {
        throw new DomainException('El proveedor no confirma una acreditacion valida.', 409);
    }
    return $id;
}
