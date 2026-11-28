
<?php
$e = static fn($v) => htmlspecialchars(
    is_scalar($v) ? (string)$v : '',
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);

$campos = [
    'antecedentes' => 'Antecedentes relevantes',
    'alergias' => 'Alergias',
    'evaluacion' => 'Evaluación médica',
    'diagnostico' => 'Diagnóstico',
    'tratamiento' => 'Tratamiento indicado',
    'recomendaciones' => 'Recomendaciones'
];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Historia clínica</title>

    <link rel="stylesheet"
          href="css/style.css?v=20261011-responsive">

    <link rel="stylesheet"
          href="css/historia-clinica.css?v=1">
</head>

<body class="page-reporte has-sidebar">

<?php require __DIR__ . '/componentes/sidebar.php'; ?>

<main class="contenedor hc-main">

    <header class="hc-header">
        <h1>
            <?= $rol === 1
                ? 'Historia clínica'
                : 'Mi historia clínica' ?>
        </h1>

        <p>
            <?= $rol === 1
                ? 'Consulta los antecedentes de tus pacientes y registra sus atenciones.'
                : 'Consulta los resúmenes de tus atenciones médicas.' ?>
        </p>
    </header>

    <?php if ($mensaje): ?>
        <p class="hc-aviso" role="status">
            <?= $e($mensaje) ?>
        </p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="hc-error" role="alert">
            <?= $e($error) ?>
        </p>
    <?php endif; ?>


    <?php if ($detalle === null): ?>

        <!-- LISTADO DE CITAS E HISTORIAS -->

        <section class="hc-card">

            <h2>
                <?= $rol === 1
                    ? 'Atenciones y citas confirmadas'
                    : 'Atenciones registradas' ?>
            </h2>

            <?php if (empty($filas)): ?>

                <p>No hay registros disponibles.</p>

            <?php else: ?>

                <div class="hc-table">

                    <table>
                        <thead>
                        <tr>
                            <th>Cita</th>
                            <th>Fecha programada</th>

                            <th>
                                <?= $rol === 1
                                    ? 'Paciente'
                                    : 'Doctor' ?>
                            </th>

                            <th>Especialidad</th>
                            <th>Modalidad</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($filas as $f): ?>

                            <?php
                            $tieneHistoria = !empty(
                                $f['historia_id']
                            );

                            $puedeRegistrar = $rol === 1
                                && hcPuedeRegistrar(
                                    $f,
                                    hcAhora()
                                );

                            // Una cita confirmada puede abrirse
                            // para consultar el expediente.
                            // Esto no autoriza registrar antes de tiempo.
                            $puedeConsultar = $tieneHistoria
                                || (
                                    $rol === 1
                                    && $f['estado'] === 'confirmada'
                                );

                            if ($tieneHistoria) {
                                $textoAccion = 'Ver resumen';
                            } elseif ($puedeRegistrar) {
                                $textoAccion = 'Registrar atención';
                            } else {
                                $textoAccion = 'Ver expediente';
                            }
                            ?>

                            <tr>

                                <td>
                                    #<?= (int)$f['cita_id'] ?>
                                </td>

                                <td>
                                    <?= $e(
                                        $f['fecha'] . ' ' .
                                        substr($f['hora'], 0, 5)
                                    ) ?>
                                </td>

                                <td>
                                    <?= $e(
                                        $rol === 1
                                            ? $f['paciente']
                                            : $f['doctor']
                                    ) ?>
                                </td>

                                <td>
                                    <?= $e($f['especialidad']) ?>
                                </td>

                                <td>
                                    <?= $e(
                                        ucfirst($f['modalidad'])
                                    ) ?>
                                </td>

                                <td>
                                    <?= $tieneHistoria
                                        ? 'Atendida'
                                        : 'Confirmada' ?>
                                </td>

                                <td>

                                    <?php if ($puedeConsultar): ?>

                                        <a
                                            class="hc-btn"
                                            href="historia_clinica.php?id=<?= (int)$f['cita_id'] ?>"
                                        >
                                            <?= $e($textoAccion) ?>
                                        </a>

                                    <?php else: ?>

                                        Aún no disponible

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>
                    </table>

                </div>

            <?php endif; ?>

        </section>


    <?php else: ?>

        <!-- INFORMACIÓN DE LA CITA SELECCIONADA -->

        <section class="hc-card">

            <div class="hc-heading">

                <h2>
                    <?= !empty($detalle['historia_id'])
                        ? 'Resumen de atención'
                        : 'Consulta del expediente' ?>

                    · Cita #<?= (int)$detalle['cita_id'] ?>
                </h2>

                <a href="historia_clinica.php">
                    Volver al historial
                </a>

            </div>

            <dl class="hc-info">

                <div>
                    <dt>Paciente</dt>
                    <dd>
                        <?= $e($detalle['paciente']) ?>
                    </dd>
                </div>

                <div>
                    <dt>Doctor</dt>
                    <dd>
                        <?= $e($detalle['doctor']) ?>
                    </dd>
                </div>

                <div>
                    <dt>Especialidad</dt>
                    <dd>
                        <?= $e($detalle['especialidad']) ?>
                    </dd>
                </div>

                <div>
                    <dt>Modalidad</dt>
                    <dd>
                        <?= $e(
                            ucfirst($detalle['modalidad'])
                        ) ?>
                    </dd>
                </div>

                <div>
                    <dt>Fecha programada</dt>
                    <dd>
                        <?= $e(
                            $detalle['fecha'] . ' ' .
                            substr($detalle['hora'], 0, 5)
                        ) ?>
                    </dd>
                </div>

                <div>
                    <dt>Motivo de consulta</dt>
                    <dd>
                        <?= $e(
                            $detalle['motivo']
                            ?: 'No registrado'
                        ) ?>
                    </dd>
                </div>

            </dl>


            <?php if (!empty($detalle['historia_id'])): ?>

                <!-- ATENCIÓN FINALIZADA -->

                <p class="hc-aviso">
                    Atención finalizada ·
                    <?= $e($detalle['fecha_atencion']) ?>
                </p>

                <div class="hc-fields">

                    <?php foreach ($campos as $campo => $titulo): ?>

                        <div class="hc-lectura">

                            <h3>
                                <?= $e($titulo) ?>
                            </h3>

                            <p>
                                <?= nl2br($e(
                                    $detalle[$campo]
                                    ?? 'No registrado'
                                )) ?>
                            </p>

                        </div>

                    <?php endforeach; ?>

                    <div class="hc-lectura">

                        <h3>Próximo control</h3>

                        <p>
                            <?= $e(
                                $detalle['proximo_control']
                                ?? 'No indicado'
                            ) ?>
                        </p>

                    </div>

                </div>


            <?php elseif (
                $rol === 1
                && hcPuedeRegistrar($detalle, hcAhora())
            ): ?>

                <!-- FORMULARIO DE NUEVA ATENCIÓN -->

                <form
                    method="post"
                    action="historia_clinica.php"
                    class="hc-form"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= $e($_SESSION['csrf_token']) ?>"
                    >

                    <input
                        type="hidden"
                        name="cita_id"
                        value="<?= (int)$detalle['cita_id'] ?>"
                    >

                    <div class="hc-fields">

                        <?php foreach ($campos as $campo => $titulo): ?>

                            <?php
                            $obligatorio = in_array(
                                $campo,
                                ['evaluacion', 'diagnostico'],
                                true
                            );
                            ?>

                            <div>

                                <label for="hc-<?= $campo ?>">

                                    <?= $e($titulo) ?>

                                    <?= $obligatorio
                                        ? '(obligatorio)'
                                        : '(opcional)' ?>

                                </label>

                                <textarea
                                    id="hc-<?= $campo ?>"
                                    name="<?= $campo ?>"
                                    rows="4"
                                    maxlength="3000"
                                    <?= $obligatorio
                                        ? 'required'
                                        : '' ?>
                                ><?= $e(
                                    $borrador[$campo] ?? ''
                                ) ?></textarea>

                            </div>

                        <?php endforeach; ?>

                        <div>

                            <label for="hc-control">
                                Próximo control (opcional)
                            </label>

                            <input
                                id="hc-control"
                                type="date"
                                name="proximo_control"
                                min="<?= hcAhora()->format('Y-m-d') ?>"
                                value="<?= $e(
                                    $borrador['proximo_control'] ?? ''
                                ) ?>"
                            >

                        </div>

                    </div>

                    <p>
                        Verifica los datos antes de finalizar.
                        Una atención finalizada no se puede editar
                        desde este módulo.
                    </p>

                    <button
                        class="hc-btn"
                        type="submit"
                    >
                        Guardar y finalizar atención
                    </button>

                </form>


            <?php else: ?>

                <!-- CONSULTA ANTICIPADA DEL EXPEDIENTE -->

                <p class="hc-aviso">
                    Puedes consultar los antecedentes médicos
                    del paciente antes de su cita.
                </p>

                <p>
                    El registro de una nueva atención se habilitará
                    cuando la cita esté confirmada, haya llegado
                    su horario y el pago esté aprobado
                    si corresponde.
                </p>

            <?php endif; ?>

        </section>


        <!-- EXPEDIENTE CLÍNICO COMPARTIDO -->

        <section class="hc-card" id="hc-expediente">

            <h2>
                Expediente clínico del paciente
            </h2>

            <p>
                <strong>Paciente:</strong>
                <?= $e($detalle['paciente']) ?>
            </p>

            <?php
            // Mostrar atenciones de todos los especialistas.
            // No duplicar la atención abierta arriba.
            $otrasAtenciones = array_values(
                array_filter(
                    $historialPaciente ?? [],
                    static function (array $atencion) use ($detalle): bool {
                        return (int)$atencion['cita_id']
                            !== (int)$detalle['cita_id'];
                    }
                )
            );
            ?>

            <p>
                Otras atenciones finalizadas:
                <strong>
                    <?= count($otrasAtenciones) ?>
                </strong>
            </p>

            <?php if (empty($otrasAtenciones)): ?>

                <p>
                    No hay otras atenciones finalizadas
                    de este paciente.
                </p>

            <?php else: ?>

                <?php foreach ($otrasAtenciones as $atencion): ?>

                    <details class="hc-lectura">

                        <summary>
                            Cita #<?= (int)$atencion['cita_id'] ?>
                            —
                            <?= $e($atencion['fecha_atencion']) ?>
                        </summary>

                        <p>
                            <strong>Médico:</strong>
                            <?= $e(
                                $atencion['doctor_nombres'] . ' ' .
                                $atencion['doctor_apellidos']
                            ) ?>
                        </p>

                        <p>
                            <strong>Especialidad:</strong>
                            <?= $e($atencion['especialidad']) ?>
                        </p>

                        <?php foreach ($campos as $campo => $titulo): ?>

                            <h3>
                                <?= $e($titulo) ?>
                            </h3>

                            <p>
                                <?= nl2br($e(
                                    $atencion[$campo]
                                    ?? 'No registrado'
                                )) ?>
                            </p>

                        <?php endforeach; ?>

                        <h3>Próximo control</h3>

                        <p>
                            <?= $e(
                                $atencion['proximo_control']
                                ?? 'No indicado'
                            ) ?>
                        </p>

                        <p>
                            <strong>
                                Atención finalizada — Solo lectura
                            </strong>
                        </p>

                    </details>

                <?php endforeach; ?>

            <?php endif; ?>

        </section>

    <?php endif; ?>

</main>

</body>
</html>
