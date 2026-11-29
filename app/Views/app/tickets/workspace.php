<?= $this->extend('app/tickets/event_layout') ?>
<?= $this->section('content') ?>
<?php $local=static fn($value)=>str_replace('T',' ',\App\Services\Tickets\EventPolicy::local($value)); $now=gmdate('Y-m-d H:i:s'); ?>
<section class="ars-home-heading flex flex-wrap items-center justify-between gap-4">
<div><p class="ars-eyebrow">ESPACIO DE TRABAJO</p><h1>Bienvenido, <?= esc($username) ?></h1><p>Organiza tus eventos y controla el ingreso de tus invitados.</p></div>
<?php if($canManageEvents): ?><a class="tickets-action" href="<?= esc(site_url('tickets/eventos'),'attr') ?>">Administrar eventos <span aria-hidden="true">›</span></a><?php endif ?>
</section>
<?php if($canManageEvents): ?>
<div class="ars-overview grid grid-cols-2 gap-3 lg:grid-cols-4">
<?php foreach(['Total de eventos'=>array_sum($eventCounts),'Abiertos'=>$eventCounts['OPEN']??0,'Borradores'=>$eventCounts['DRAFT']??0,'Cerrados'=>$eventCounts['CLOSED']??0] as $label=>$value): ?><div class="ars-metric"><small><?= esc($label) ?></small><strong><?= esc((string)$value) ?></strong></div><?php endforeach ?>
</div>
<?php endif ?>
<div class="ars-home-grid <?= $canManageEvents&&$canValidate?'':'ars-home-single' ?>">
<?php if($canManageEvents): ?>
<section class="tickets-notice ars-home-panel"><div class="ars-home-panel-head"><span class="ars-home-icon"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 5h16v15H4z M8 3v4 M16 3v4 M4 10h16"/></svg></span><div><h2>Gestión de eventos</h2><p>Configuración, emisión, ventas y reportes.</p></div></div>
<div class="ars-home-list">
<?php foreach($recentEvents as $item): ?><a class="ars-home-row" href="<?= esc(site_url('tickets/eventos/'.$item['id']),'attr') ?>"><div><strong><?= esc($item['name']) ?></strong><small><?= esc($local($item['starts_at'])) ?> · <?= esc($item['venue']) ?></small></div><?= view('app/tickets/components/status_badge',['status'=>$item['status']]) ?><span aria-hidden="true">›</span></a><?php endforeach ?>
<?php if(!$recentEvents): ?><p class="ars-home-empty">Todavía no hay eventos registrados.</p><?php endif ?>
</div><a class="ars-text-action ars-home-all" href="<?= esc(site_url('tickets/eventos'),'attr') ?>">Ver todos los eventos <span aria-hidden="true">→</span></a></section>
<?php endif ?>
<?php if($canValidate): ?>
<section class="tickets-notice ars-home-panel"><div class="ars-home-panel-head"><span class="ars-home-icon"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 9V3h6 M15 3h6v6 M21 15v6h-6 M9 21H3v-6 M5 12h14"/></svg></span><div><h2>ARS Access</h2><p>Lectura QR y confirmación de ingresos.</p></div></div>
<div class="ars-home-list">
<?php foreach($accessEvents as $item): $active=$now >= $item['access_from'] && $now <= $item['access_to']; ?>
<article class="ars-home-access"><div class="ars-home-access-head"><strong><?= esc($item['name']) ?></strong><span class="ars-status <?= $active?'ars-status-green':'ars-status-neutral' ?>"><?= $active?'Horario de acceso vigente':'Fuera de horario' ?></span></div><small><?= esc($item['venue']) ?> · <?= esc($local($item['starts_at'])) ?></small><a class="tickets-action" href="<?= esc(site_url('tickets/eventos/'.$item['id'].'/acceso/escaner'),'attr') ?>">Abrir lector QR <span aria-hidden="true">›</span></a></article>
<?php endforeach ?>
<?php if(!$accessEvents): ?><p class="ars-home-empty">No hay eventos abiertos autorizados para tu cuenta.</p><?php endif ?>
</div></section>
<?php endif ?>
<?php if(!$canManageEvents&&!$canValidate): ?><section class="tickets-notice"><h2>Sin operaciones disponibles</h2><p>Consulta al administrador para obtener los permisos correspondientes.</p></section><?php endif ?>
</div>
<?= $this->endSection() ?>
