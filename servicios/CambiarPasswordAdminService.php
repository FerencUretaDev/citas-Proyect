<?php
require_once dirname(__DIR__).'/repositorios/CambiarPasswordAdminDAO.php';

function identidadPasswordAdmin(array $sesion): ?array {
    if (!in_array($sesion['rol'] ?? null, [2, '2'], true)) return null;
    $valores = [];
    foreach (['id','version_sesion'] as $campo) {
        $valor = $sesion[$campo] ?? null;
        if (!is_int($valor) && !is_string($valor)) return null;
        $n = filter_var($valor, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>2147483647]]);
        if ($n === false) return null;
        $valores[] = $n;
    }
    return $valores;
}

function validarNuevaPasswordAdmin(mixed $actual, mixed $nueva, mixed $confirmacion): ?string {
    if (!is_string($actual) || !is_string($nueva) || !is_string($confirmacion)
        || $actual === '' || strlen($actual)>72 || strlen($nueva)>72 || strlen($confirmacion)>72
        || str_contains($actual, "\0") || str_contains($nueva, "\0")) {
        return 'Introduce contraseñas válidas (máximo 72 bytes).';
    }
    if ($nueva !== $confirmacion) return 'Las contraseñas nuevas no coinciden.';
    if ($actual === $nueva) return 'La nueva contraseña debe ser diferente de la actual.';
    if (preg_match('/\A[^\p{C}]{12,72}\z/u', $nueva)!==1
        || preg_match('/\p{Lu}/u', $nueva)!==1 || preg_match('/\p{Ll}/u', $nueva)!==1
        || preg_match('/[0-9]/', $nueva)!==1 || preg_match('/[\p{P}\p{S}]/u', $nueva)!==1) {
        return 'Usa al menos 12 caracteres, mayúscula, minúscula, número y símbolo.';
    }
    return null;
}

function cambiarPasswordAdmin(mysqli $db, array $sesion, array $datos): ?string {
    $identidad = identidadPasswordAdmin($sesion);
    if ($identidad === null) throw new DomainException('Acceso denegado.');
    [$id,$version] = $identidad;
    $actual=$datos['actual']??null; $nueva=$datos['nueva']??null; $confirmacion=$datos['confirmacion']??null;
    $error=validarNuevaPasswordAdmin($actual,$nueva,$confirmacion);
    if ($error!==null) return $error;
    $cuenta=cuentaPasswordAdminDAO($db,$id);
    if (!$cuenta || (string)$cuenta['version_sesion']!==(string)$version)
        return 'La sesión ha cambiado. Vuelve a iniciar sesión.';
    if (!password_verify($actual,$cuenta['password'])) return 'La contraseña actual es incorrecta.';
    if (password_verify($nueva,$cuenta['password'])) return 'La nueva contraseña debe ser diferente de la actual.';
    $hash=password_hash($nueva,PASSWORD_DEFAULT);
    return actualizarPasswordAdminDAO($db,$id,$version,$cuenta['password'],$hash)
        ? null : 'La cuenta ha cambiado. Vuelve a iniciar sesión.';
}
