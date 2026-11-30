<?php
$paginaActiva = $paginaActiva ?? "panel";

$menusPorRol = [
    0 => [
    ["panel", "panel", "⌂", "Inicio"],
    ["sacar_cita", "sacar_cita", "📅", "Sacar cita"],
    ["citas", "panel", "📋", "Mis citas"],
    ["lista_espera", "lista_espera.php", "⌛", "Mi lista de espera"],
    ["historial_citas", "historial_citas", "🕒", "Historial de citas"],
    ["historia_clinica", "historia_clinica.php", "📋", "Mi historia clínica"]
    ],
    1 => [
        ["panel", "panel", "⌂", "Inicio"],
        ["citas", "panel", "📅", "Mis citas"],
        ["historia_clinica", "historia_clinica.php", "📋", "Historia clínica"]
    ],
    2 => [
    ["panel", "panel", "⌂", "Inicio"],
    ["reportes", "reporte_citas", "📊", "Dashboard"],
    ["citas", "citas_admin", "📅", "Citas"],
    ["pacientes", "pacientes", "👥", "Pacientes"],
    ["doctores", "doctores", "👨‍⚕️", "Doctores"],
    ["ausencias_doctores", "ausencias_doctores", "📆", "Ausencias"],
    ["lista_espera_admin", "lista_espera_admin.php", "⌛", "Lista de espera"],
    ["recuperacion_admin", "recuperacion_admin.php", "🔔", "Recuperación" . (isset($recuperacionesPendientes) ? " (" . (int)$recuperacionesPendientes . ")" : "")],
    ["auditoria", "auditoria.php", "🛡", "Auditoría"],
    ["cambiar_password_admin", "cambiar_password_admin.php", "🔒", "Cambiar contraseña"]
    ]
];

$opcionesSidebar = $menusPorRol[(int)($_SESSION["rol"] ?? -1)] ?? [];
?>
<aside class="sidebar">
    <div class="logo">
        <div class="logo-icon">✚</div>
        <div class="logo-text">Sistema de<br>Citas Médicas</div>
    </div>

    <nav class="menu" aria-label="Navegación principal">
        <?php foreach ($opcionesSidebar as [$clave, $href, $icono, $etiqueta]): ?>
            <a href="<?php echo htmlspecialchars($href, ENT_QUOTES, "UTF-8"); ?>" class="<?php echo $paginaActiva === $clave ? "activo" : ""; ?><?php echo $clave === "sacar_cita" || ((int)($_SESSION["rol"] ?? -1) === 2 && $clave === "citas") ? " menu-destacado" : ""; ?>" <?php echo $paginaActiva === $clave ? 'aria-current="page"' : ""; ?>>
                <div class="menu-icon" aria-hidden="true"><?php echo $icono; ?></div>
                <span><?php echo htmlspecialchars($etiqueta, ENT_QUOTES, "UTF-8"); ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <form class="cerrar-sesion" method="POST" action="logout">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token"] ?? "", ENT_QUOTES, "UTF-8"); ?>">
        <button type="submit" class="logout-button" aria-label="Cerrar sesión">
            <span>🚪</span>
            <span>Cerrar sesión</span>
        </button>
    </form>
</aside>
