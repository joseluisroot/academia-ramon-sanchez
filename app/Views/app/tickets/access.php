<?= $this->extend('app/tickets/event_layout') ?>
<?= $this->section('content') ?>
<?php $url=site_url('tickets/eventos/'.$event['id'].'/acceso');$active=array_filter($points,static fn($p)=>(int)$p['active']===1); ?>
<section class="tickets-hero"><span class="tickets-kicker">CONTROL DE ACCESO</span><h1><?= esc($event['name']) ?></h1><p>Ventana local: <?= esc(str_replace('T',' ',\App\Services\Tickets\EventPolicy::local($event['access_from']))) ?> — <?= esc(str_replace('T',' ',\App\Services\Tickets\EventPolicy::local($event['access_to']))) ?> · <?= esc($event['status']) ?></p></section>
<section class="tickets-notice"><h2>Operación en puerta</h2><p>Abre el lector exclusivo para verificar y registrar ingresos desde el celular.</p><p><a class="tickets-action" href="<?= esc($url.'/escaner','attr') ?>">Abrir ARS Access</a></p></section>
<?php if($admin): ?>
<section class="tickets-notice"><h2>Asistencia registrada</h2><p>Actualiza la página para consultar los últimos datos.</p><div class="tickets-metrics"><?php foreach(['Adultos ingresados'=>($totals['adults']??0).' / '.($entitlements['adults']??0),'Alumnos ingresados'=>($totals['students']??0).' / '.($entitlements['students']??0),'Tarjetas activadas'=>$entitlements['cards']??0,'Personas ingresadas'=>(int)($totals['adults']??0)+(int)($totals['students']??0)] as $k=>$v): ?><div><small><?= esc($k) ?></small><strong><?= esc((string)$v) ?></strong></div><?php endforeach ?></div><a class="tickets-action" href="<?= esc($url,'attr') ?>">Actualizar asistencia</a></section>
<section class="tickets-notice ars-points-panel" aria-labelledby="ars-points-title">
<header class="ars-points-heading flex flex-wrap items-center justify-between gap-3">
<div><h2 id="ars-points-title">Puntos de acceso</h2><p>Organiza las entradas y controla qué puestos pueden registrar ingresos.</p></div>
<div class="ars-points-count"><span class="ars-status ars-status-green"><?= count($active) ?> activos</span><span class="ars-status ars-status-neutral"><?= count($points)-count($active) ?> inactivos</span></div>
</header>
<form data-ars-ajax="mutation" class="tickets-form ars-point-create" method="post" action="<?= esc($url.'/configurar','attr') ?>">
<?= csrf_field() ?><input type="hidden" name="action" value="point">
<label>Nombre del puesto<input name="name" maxlength="100" placeholder="Ej. Entrada principal" required></label>
<button type="submit"><i class="fa-solid fa-plus" aria-hidden="true"></i> Crear punto</button>
</form>
<div class="ars-points-list">
<?php foreach($points as $p): $enabled=(int)$p['active']===1; ?>
<article class="ars-point-row">
<div class="ars-point-icon" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21h16 M6 21V4l10-2v19 M16 5h3v16 M12 12h.01"/></svg></div>
<div class="ars-point-name"><strong><?= esc($p['name']) ?></strong><small>Puesto de acceso #<?= esc((string)$p['id']) ?></small></div>
<span class="ars-status <?= $enabled?'ars-status-green':'ars-status-neutral' ?>"><span class="ars-point-dot" aria-hidden="true"></span><?= $enabled?'Activo':'Inactivo' ?></span>
<form data-ars-ajax="mutation" class="ars-point-action" method="post" action="<?= esc($url.'/configurar','attr') ?>" data-confirm-title="<?= $enabled?'Deshabilitar punto de acceso':'Habilitar punto de acceso' ?>" data-confirm-text="<?= $enabled?'Deshabilitar':'Habilitar' ?>" <?= $enabled?'data-confirm="Este puesto dejará de registrar ingresos mientras esté deshabilitado. ¿Deseas continuar?"':'' ?>>
<?= csrf_field() ?><input type="hidden" name="action" value="<?= $enabled?'disable_point':'enable_point' ?>"><input type="hidden" name="target" value="<?= esc((string)$p['id'],'attr') ?>">
<button type="submit" class="ars-point-toggle <?= $enabled?'is-disable':'is-enable' ?>" aria-label="<?= esc(($enabled?'Deshabilitar ':'Habilitar ').$p['name'],'attr') ?>"><i class="fa-solid <?= $enabled?'fa-pause':'fa-play' ?>" aria-hidden="true"></i> <?= $enabled?'Deshabilitar':'Habilitar' ?></button>
</form>
</article>
<?php endforeach ?>
<?php if(!$points): ?><div class="ars-home-empty">Todavía no hay puntos de acceso. Crea el primero para comenzar.</div><?php endif ?>
</div>
</section>
<section class="tickets-notice"><h2>Operadores autorizados</h2><p>Selecciona cuentas activas previamente invitadas al grupo Operador de eventos. El permiso se limita a este evento.</p>
<?php if($candidates): ?><form data-ars-ajax="mutation" class="tickets-form" method="post" action="<?= esc($url.'/configurar','attr') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="grant"><label>Cuenta <select name="target"><?php foreach($candidates as $u): ?><option value="<?= esc((string)$u['id'],'attr') ?>"><?= esc(($u['username']??'Usuario').' #'.$u['id']) ?></option><?php endforeach ?></select></label><button>Autorizar operador</button></form><?php endif ?>
<?php foreach($operators as $u): ?><p><?= esc(($u['username']??'Usuario').' #'.$u['user_id']) ?> · <?= $u['revoked_at']?'Revocado':'Autorizado' ?></p><?php if(!$u['revoked_at']): ?><form data-ars-ajax="mutation" method="post" action="<?= esc($url.'/configurar','attr') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="revoke"><input type="hidden" name="target" value="<?= esc((string)$u['user_id'],'attr') ?>"><button class="tickets-danger">Revocar</button></form><?php endif ?><?php endforeach ?></section>
<section class="tickets-notice"><h2>Últimas 100 verificaciones e ingresos</h2><div class="tickets-table-scroll"><table class="tickets-table"><thead><tr><th>Correlativo</th><th>Operación</th><th>Resultado</th><th>Adultos</th><th>Alumnos</th><th>Operador</th><th>Puesto</th><th>Fecha local</th></tr></thead><tbody><?php foreach($logs as $l): ?><tr><td><?= esc($l['serial_number']===null?'—':str_pad((string)$l['serial_number'],6,'0',STR_PAD_LEFT)) ?></td><td><?= esc($l['operation']) ?></td><td><?= esc($l['result']) ?></td><td><?= esc((string)$l['adult_qty']) ?></td><td><?= esc((string)$l['student_qty']) ?></td><td><?= esc($l['username']??'—') ?></td><td><?= esc($l['point']) ?></td><td><?= esc(\App\Services\Tickets\EventPolicy::local($l['created_at'])) ?></td></tr><?php endforeach ?></tbody></table></div></section>
<?php endif ?>
<?= $this->endSection() ?>
