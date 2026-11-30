<?php

function cuentaPasswordAdminDAO(mysqli $db, int $id): ?array {
    $stmt = $db->prepare('SELECT password, version_sesion FROM usuarios WHERE id=? AND rol=2');
    try {
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    } finally { $stmt->close(); }
}

// Compare-and-swap: impide actualizar con una sesion o hash obsoletos.
function actualizarPasswordAdminDAO(mysqli $db, int $id, int $version, string $anterior, string $nuevo): bool {
    $db->begin_transaction();
    try {
        $stmt = $db->prepare('UPDATE usuarios SET password=?, version_sesion=version_sesion+1
            WHERE id=? AND rol=2 AND version_sesion=? AND BINARY password=BINARY ?');
        try {
            $stmt->bind_param('siis', $nuevo, $id, $version, $anterior);
            $stmt->execute();
            $actualizado = $stmt->affected_rows === 1;
        } finally { $stmt->close(); }
        if (!$actualizado) { $db->rollback(); return false; }
        $stmt = $db->prepare("UPDATE tokens_cuenta SET fecha_revocacion=UTC_TIMESTAMP()
            WHERE usuario_id=? AND finalidad IN ('recuperar_password','recuperar_asistencia')
            AND fecha_uso IS NULL AND fecha_revocacion IS NULL");
        try { $stmt->bind_param('i', $id); $stmt->execute(); }
        finally { $stmt->close(); }
        $db->commit();
        return true;
    } catch (Throwable $e) { $db->rollback(); throw $e; }
}
