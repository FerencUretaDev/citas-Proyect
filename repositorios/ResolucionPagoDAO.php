
<?php

function registrarResolucionPagoDAO(
    mysqli $db,
    int $pagoId,
    int $citaId,
    int $administradorId,
    string $accion,
    string $motivo,
    string $estadoPagoAnterior,
    string $estadoPagoNuevo,
    string $estadoCitaAnterior,
    string $estadoCitaNuevo
): int {

    $sql = "INSERT INTO resoluciones_pagos (
        pago_id,
        cita_id,
        administrador_id,
        accion,
        motivo,
        estado_pago_anterior,
        estado_pago_nuevo,
        estado_cita_anterior,
        estado_cita_nuevo
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $db->prepare($sql);

    try {
        $stmt->bind_param(
            "iiissssss",
            $pagoId,
            $citaId,
            $administradorId,
            $accion,
            $motivo,
            $estadoPagoAnterior,
            $estadoPagoNuevo,
            $estadoCitaAnterior,
            $estadoCitaNuevo
        );

        $stmt->execute();

        return (int) $stmt->insert_id;

    } finally {
        $stmt->close();
    }
}