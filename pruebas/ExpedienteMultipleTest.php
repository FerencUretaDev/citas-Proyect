<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once dirname(__DIR__) . '/config/Conexion.php';
require_once dirname(__DIR__) . '/repositorios/HistoriaClinicaDAO.php';

$pacienteId = 2;
$conexion->begin_transaction();

try {
    $antes = hcHistorialPorPacienteDAO(
        $conexion,
        $pacienteId
    );

    $nuevasCitas = [];

    $casos = [
        [
            'doctor' => 1,
            'fecha' => '2099-12-30',
            'evaluacion' => 'Evaluacion ficticia A',
            'diagnostico' => 'Diagnostico ficticio A'
        ],
        [
            'doctor' => 2,
            'fecha' => '2099-12-31',
            'evaluacion' => 'Evaluacion ficticia B',
            'diagnostico' => 'Diagnostico ficticio B'
        ]
    ];

    foreach ($casos as $caso) {

        $stmt = $conexion->prepare(
            "INSERT INTO citas
             (paciente_id, doctor_id, fecha, hora,
              modalidad, estado, motivo)
             VALUES (?, ?, ?, '09:00:00',
                     'presencial', 'atendida', ?)"
        );

        try {
            $motivo = 'PRUEBA TEMPORAL';

            $stmt->bind_param(
                'iiss',
                $pacienteId,
                $caso['doctor'],
                $caso['fecha'],
                $motivo
            );

            $stmt->execute();

            $citaId = $conexion->insert_id;
            $nuevasCitas[] = $citaId;

        } finally {
            $stmt->close();
        }

        $stmt = $conexion->prepare(
            "INSERT INTO historias_clinicas
             (cita_id, evaluacion, diagnostico, fecha_atencion)
             VALUES (?, ?, ?, ?)"
        );

        try {
            $fechaAtencion = $caso['fecha'] . ' 09:30:00';

            $stmt->bind_param(
                'isss',
                $citaId,
                $caso['evaluacion'],
                $caso['diagnostico'],
                $fechaAtencion
            );

            $stmt->execute();

        } finally {
            $stmt->close();
        }
    }

    $despues = hcHistorialPorPacienteDAO(
        $conexion,
        $pacienteId
    );

    if (count($despues) !== count($antes) + 2) {
        throw new RuntimeException(
            'No se encontraron las dos atenciones nuevas.'
        );
    }

    $encontradas = array_values(array_filter(
        $despues,
        static fn(array $fila): bool =>
            in_array(
                (int)$fila['cita_id'],
                $nuevasCitas,
                true
            )
    ));

    if (count($encontradas) !== 2) {
        throw new RuntimeException(
            'Las atenciones no pertenecen al expediente esperado.'
        );
    }

    $diagnosticos = array_column(
        $encontradas,
        'diagnostico'
    );

    if (
        !in_array('Diagnostico ficticio A', $diagnosticos, true) ||
        !in_array('Diagnostico ficticio B', $diagnosticos, true)
    ) {
        throw new RuntimeException(
            'Los diagnosticos no se conservaron.'
        );
    }

    // Verificar que las atenciones originales no cambiaron.
    $originales = array_values(array_filter(
        $despues,
        static fn(array $fila): bool =>
            !in_array(
                (int)$fila['cita_id'],
                $nuevasCitas,
                true
            )
    ));

    if ($originales !== $antes) {
        throw new RuntimeException(
            'Los registros anteriores cambiaron.'
        );
    }

    echo "OK: Dos atenciones del mismo paciente" . PHP_EOL;
    echo "OK: Dos medicos diferentes" . PHP_EOL;
    echo "OK: Diagnosticos independientes" . PHP_EOL;
    echo "OK: Historia anterior conservada" . PHP_EOL;

} finally {
    // Nunca conservar los registros ficticios.
    $conexion->rollback();
}

$final = hcHistorialPorPacienteDAO(
    $conexion,
    $pacienteId
);

if ($final !== $antes) {
    throw new RuntimeException(
        'La base de datos no regreso al estado inicial.'
    );
}

echo "OK: Datos de prueba revertidos" . PHP_EOL;
echo PHP_EOL;
echo "PRUEBA DE EXPEDIENTE MULTIPLE: OK" . PHP_EOL;
