
<?php

require_once dirname(__DIR__) . '/config/Conexion.php';
require_once dirname(__DIR__) . '/servicios/ResolucionPagoService.php';

function probarRevision(mysqli $db, int $citaId): void
{
    try {
        verificarPagoEnRevision($db, $citaId);

        echo "Cita #{$citaId}: verificacion aceptada" . PHP_EOL;

    } catch (DomainException $e) {
        echo "Cita #{$citaId}: rechazada - "
            . $e->getMessage() . PHP_EOL;

    } catch (Throwable $e) {
        echo "Cita #{$citaId}: error tecnico - "
            . get_class($e) . PHP_EOL;
    }
}

probarRevision($conexion, 6);
probarRevision($conexion, 8);
probarRevision($conexion, 10);
