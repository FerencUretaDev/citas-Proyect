<?php

require_once dirname(__DIR__) . '/servicios/ReprogramacionService.php';

$ahora = new DateTimeImmutable(
    '2026-11-28 10:00:00',
    new DateTimeZone('America/Lima')
);

function comprobarReprogramacion(
    string $nombre,
    bool $resultado,
    bool $esperado
): void {
    if ($resultado !== $esperado) {
        throw new RuntimeException("ERROR: {$nombre}");
    }

    echo "OK: {$nombre}" . PHP_EOL;
}

$cita = [
    'estado' => 'confirmada',
    'fecha' => '2026-11-29',
    'hora' => '09:30:00',
    'paciente_activo' => 1,
    'paciente_usuario_id' => 5
];

comprobarReprogramacion(
    'Paciente puede solicitar reprogramacion futura',
    puedeReprogramarCitaPaciente($cita, $ahora),
    true
);

$citaPasada = $cita;
$citaPasada['fecha'] = '2026-11-27';

comprobarReprogramacion(
    'Paciente no puede reprogramar una cita pasada',
    puedeReprogramarCitaPaciente($citaPasada, $ahora),
    false
);

comprobarReprogramacion(
    'Administrador autorizado',
    autorizarReprogramacion($cita, 2, 1),
    true
);

comprobarReprogramacion(
    'Paciente propietario autorizado',
    autorizarReprogramacion($cita, 0, 5),
    true
);

comprobarReprogramacion(
    'Paciente ajeno rechazado',
    autorizarReprogramacion($cita, 0, 9),
    false
);

$doctor = [
    'hora_inicio' => '09:00:00',
    'hora_fin' => '11:00:00',
    'refrigerio_inicio' => null,
    'refrigerio_fin' => null
];

$turnos = turnosValidosReprogramacion(
    $doctor,
    '2026-11-29',
    $ahora
);

comprobarReprogramacion(
    'Generacion de cuatro turnos de 30 minutos',
    $turnos === [
        '09:00:00',
        '09:30:00',
        '10:00:00',
        '10:30:00'
    ],
    true
);

echo PHP_EOL;
echo 'PRUEBAS DE REPROGRAMACION FINALIZADAS.' . PHP_EOL;
