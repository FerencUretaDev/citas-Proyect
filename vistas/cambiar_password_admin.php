<?php if (empty($vistaPasswordAdmin)) { http_response_code(403); exit; }
$esc = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cambiar contraseña | Sistema de Citas Médicas</title>
<link rel="stylesheet" href="css/style.css?v=20261011-responsive">
<style>
.password-admin-card{max-width:620px;margin-inline:auto}.password-admin-form{display:grid;gap:16px;margin:20px 0}.password-admin-form label{display:grid;gap:7px;font-weight:600}.password-admin-form input[type=password]{width:100%;box-sizing:border-box;padding:12px;border:1px solid #94a3b8;border-radius:8px;font:inherit}.password-admin-note{padding:14px;border-radius:8px;background:#eff6ff;color:#1e3a5f;line-height:1.55}.password-admin-error{padding:12px;background:#fef2f2;color:#991b1b;border-radius:8px}.password-admin-actions{display:flex;gap:12px;align-items:center;flex-wrap:wrap}
</style></head>
<body class="page-pacientes has-sidebar">
<?php require __DIR__.'/componentes/sidebar.php'; ?>
<main class="pacientes-page"><section class="pacientes-form-section password-admin-card">
<h1>Cambiar contraseña</h1>
<p>Actualiza la contraseña de tu cuenta de administrador.</p>
<?php if ($error!==''): ?><p class="password-admin-error" role="alert"><?= $esc($error) ?></p><?php endif; ?>
<form method="post" action="cambiar_password_admin.php" class="password-admin-form">
<input type="hidden" name="csrf_token" value="<?= $esc($csrf) ?>">
<label>Contraseña actual<input type="password" name="actual" autocomplete="current-password" maxlength="72" required></label>
<label>Nueva contraseña<input type="password" name="nueva" autocomplete="new-password" minlength="12" maxlength="72" required></label>
<label>Confirmar nueva contraseña<input type="password" name="confirmacion" autocomplete="new-password" minlength="12" maxlength="72" required></label>
<div class="password-admin-note">Usa al menos 12 caracteres, una mayúscula, una minúscula, un número y un símbolo. Máximo 72 bytes. Al guardar se cerrarán las sesiones anteriores y deberás iniciar sesión con la nueva contraseña.</div>
<div class="paciente-form-footer password-admin-actions"><button type="submit" class="boton">Actualizar contraseña</button><a href="panel" class="pacientes-cancel">Cancelar</a></div>
</form></section></main><script src="js/javascript.js" defer></script></body></html>
