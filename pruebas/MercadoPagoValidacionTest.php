
<?php

require_once dirname(__DIR__) .
    '/servicios/MercadoPagoService.php';

function comprobar(
    string $descripcion,
    bool $obtenido,
    bool $esperado
): void {
    if ($obtenido !== $esperado) {
        echo "ERROR: {$descripcion}" . PHP_EOL;
        throw new RuntimeException(
            "La prueba no obtuvo el resultado esperado."
        );
    }

    echo "OK: {$descripcion}" . PHP_EOL;
}

// Pago local simulado.
$pago = [
    'id_orden_mp' => 'ORDTST1234567890',
    'referencia_externa' => 'cita-test-ejemplo',
    'moneda' => 'PEN',
    'monto' => '80.00'
];

// Respuesta simulada de Mercado Pago.
$orden = [
    'id' => 'ORDTST1234567890',
    'external_reference' => 'cita-test-ejemplo',
    'currency' => 'PEN',
    'total_amount' => '80.00',
    'total_paid_amount' => '80.00',
    'status' => 'processed',
    'status_detail' => 'accredited',
    'transactions' => ['payments' => [[
        'id' => 'PAYTEST1234567890', 'status' => 'processed',
        'status_detail' => 'accredited', 'paid_amount' => '80.00'
    ]]]
];

// Prueba 1: acreditacion correcta.
comprobar(
    'Pago acreditado correctamente',
    mpPagoAcreditado($orden, $pago),
    true
);

// Prueba 2: importe incorrecto.
$ordenIncorrecta = $orden;
$ordenIncorrecta['total_paid_amount'] = '50.00';

comprobar(
    'Rechaza importe acreditado incorrecto',
    mpPagoAcreditado($ordenIncorrecta, $pago),
    false
);

// Prueba 3: referencia diferente.
$ordenIncorrecta = $orden;
$ordenIncorrecta['external_reference'] = 'otra-cita';

comprobar(
    'Rechaza referencia diferente',
    mpPagoAcreditado($ordenIncorrecta, $pago),
    false
);

// Prueba 4: pago no acreditado.
$ordenIncorrecta = $orden;
$ordenIncorrecta['status'] = 'processing';

comprobar(
    'Rechaza pago no acreditado',
    mpPagoAcreditado($ordenIncorrecta, $pago),
    false
);

// Prueba 5: identificador de orden diferente.
$ordenIncorrecta = $orden;
$ordenIncorrecta['id'] = 'ORDTST9999999999';

comprobar(
    'Rechaza orden diferente',
    mpPagoAcreditado($ordenIncorrecta, $pago),
    false
);

echo PHP_EOL;
echo "PRUEBAS DE VALIDACION FINALIZADAS." . PHP_EOL;
