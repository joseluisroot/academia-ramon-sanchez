<?= $this->extend('app/tickets/event_layout') ?>
<?= $this->section('content') ?>
<?php $counts=array_count_values(array_column($events,'status')); ?>
<div class="ars-page-heading flex flex-wrap items-center justify-between gap-4"><div><p class="ars-eyebrow">Gestión de eventos</p><h1>Eventos</h1><p>Organiza tus eventos, configura entradas y controla la operación.</p></div><a class="tickets-action" href="#crear-evento" data-open-create>+ Nuevo evento</a></div>
<div class="ars-overview grid grid-cols-2 gap-3 lg:grid-cols-4">
<?php foreach(['Registrados'=>count($events),'Abiertos'=>$counts['OPEN']??0,'Borradores'=>$counts['DRAFT']??0,'Cerrados'=>$counts['CLOSED']??0] as $label=>$number): ?><div class="ars-metric"><small><?= esc($label) ?></small><strong><?= esc((string)$number) ?></strong></div><?php endforeach ?>
</div>
<section class="tickets-notice"><div class="ars-section-heading"><div><h2>Eventos registrados</h2><p>Últimos 100 eventos disponibles.</p></div></div>
<div class="ars-filters"><label>Buscar evento<input id="ars-event-search" type="search" placeholder="Nombre o lugar"></label><label>Estado<select id="ars-event-status"><option value="">Todos</option><option value="DRAFT">Borrador</option><option value="OPEN">Abierto</option><option value="CLOSED">Cerrado</option><option value="CANCELLED">Cancelado</option></select></label></div>
<div class="tickets-table-scroll"><table class="tickets-table"><thead><tr><th>Evento</th><th>Fecha local</th><th>Capacidad</th><th>Estado</th><th>Acción</th></tr></thead><tbody>
<?php foreach($events as $item): ?><tr data-event-row data-status="<?= esc($item['status'],'attr') ?>"><td><strong><?= esc($item['name']) ?></strong><small class="ars-table-sub"><?= esc($item['venue']) ?></small></td><td><?= esc(str_replace('T',' ',\App\Services\Tickets\EventPolicy::local($item['starts_at']))) ?></td><td><?= esc((string)$item['capacity']) ?></td><td><?= view('app/tickets/components/status_badge',['status'=>$item['status']]) ?></td><td><a class="ars-text-action" href="<?= esc(site_url('tickets/eventos/'.$item['id']),'attr') ?>">Administrar <span aria-hidden="true">›</span></a></td></tr><?php endforeach ?>
</tbody></table></div><p id="ars-event-empty" <?= $events?'hidden':'' ?> role="status">No hay eventos que coincidan.</p></section>
<details class="tickets-notice ars-create" id="crear-evento" <?= session('error')?'open':'' ?>><summary>Crear evento</summary><p>Define la información básica. Podrás configurar los tipos de entradas después.</p><form data-ars-ajax="event" class="tickets-form ars-event-form" method="post" action="<?= esc(site_url('tickets/eventos'),'attr') ?>"><?= csrf_field() ?><?= view('app/tickets/event_fields') ?><button>Crear borrador</button></form></details>
<?= $this->endSection() ?>
