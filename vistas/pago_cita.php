<?php
require_once dirname(__DIR__).'/servicios/CodigoCitaService.php';
?>
<?php $e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); ?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Pago de cita</title><link rel="stylesheet" href="css/style.css?v=20261011-responsive"><link rel="stylesheet" href="css/pago-cita.css?v=1"></head>
<body class="page-reporte has-sidebar"><?php require __DIR__.'/componentes/sidebar.php'; ?><main class="contenedor"><section class="pago-card"><span class="pago-test">MERCADO PAGO · AMBIENTE DE PRUEBA</span><h1>Pago de cita <?= formatearCodigoCita((int)$citaId) ?></h1><p>Utiliza únicamente tarjetas de prueba, sin iniciar sesión en Mercado Pago. No se realiza un cobro real.</p>
<?php if($mensaje!==''): ?><p class="pago-aviso" role="status"><?= $e($mensaje) ?></p><?php endif; ?>
<?php if(!empty($retornoCheckout)): ?>
<p class="pago-aviso" role="status">Has regresado al sistema de citas médicas. <?php if($pago['id_orden_mp']!==null): ?>Selecciona <strong>Verificar pago</strong> para consultar el estado real de esta operación.<?php else: ?>Todavía no hay una orden verificable. Consulta al administrador si ya realizaste el pago.<?php endif; ?> No realices otro pago para esta cita hasta comprobar su estado.</p>
<?php endif; ?>
<dl><dt>Modalidad</dt><dd><?= $e(ucfirst($cita['modalidad'])) ?></dd><dt>Fecha y hora</dt><dd><?= $e($cita['fecha'].' '.substr($cita['hora'],0,5)) ?></dd><dt>Estado de la cita</dt><dd><?= $e(ucfirst($cita['estado'])) ?></dd><dt>Estado financiero</dt><dd><?= $e(ucfirst(str_replace('_',' ',$pago['estado']))) ?></dd><dt>Importe de prueba</dt><dd class="pago-monto">S/ <?= $e($pago['monto']) ?></dd></dl>
<?php if($pago['estado']==='aprobado'): ?><p>Pago verificado con la API de Mercado Pago. No vuelvas a pagar esta cita.</p><?php elseif($pago['estado']==='revision'): ?><p>El pago requiere revisión administrativa. No realices otro pago para esta cita.</p><?php else: ?><p>Tras pagar en Checkout, regresa a este panel y selecciona <strong>Verificar pago</strong>. Si Mercado Pago no te redirige, vuelve al sistema desde el navegador. No generes otra cita para el mismo turno.</p><?php endif; ?>
<div class="pago-acciones">
<?php if($rol===2&&$pago['estado']==='revision'&&$pago['proveedor']==='mercadopago'&&$pago['ambiente']==='test'&&mpIdPrueba($pago['id_orden_mp']??null)&&in_array($cita['estado'],['pendiente','confirmada'],true)): ?>
<a class="boton" href="reprogramar_cita.php?id=<?= (int)$citaId ?>&amp;origen=citas&amp;modo=resolver_pago">Resolver y reprogramar</a>
<?php endif; ?>
<?php if($rol===0&&$cita['estado']==='pendiente'&&in_array($pago['estado'],['pendiente','rechazado','en_proceso'],true)): ?>
<form method="post"><input type="hidden" name="cita_id" value="<?= (int)$citaId ?>"><input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']) ?>"><button type="submit" name="accion" value="crear">Ir a Mercado Pago</button></form><?php endif; ?>
<?php if($pago['id_orden_mp']!==null): ?><form method="post"><input type="hidden" name="cita_id" value="<?= (int)$citaId ?>"><input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']) ?>"><button type="submit" name="accion" value="verificar">Verificar pago</button></form><?php endif; ?>
<?php if($pago['id_orden_mp']!==null&&$cita['estado']==='pendiente'&&in_array($pago['estado'],['pendiente','rechazado','en_proceso'],true)): ?><form method="post"><input type="hidden" name="cita_id" value="<?= (int)$citaId ?>"><input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']) ?>"><button type="submit" name="accion" value="cancelar" class="pago-cancelar">Solicitar cancelación de orden</button></form><?php endif; ?>
<a class="boton" href="<?= $rol===2?'citas_admin':'panel' ?>">Volver a mis citas / panel</a></div>
<p class="pago-nota">El turno solo se libera cuando Mercado Pago confirma la cancelación. Reembolsos y vencimiento automático aún no están habilitados.</p></section></main></body></html>
