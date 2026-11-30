<?= $this->extend('app/tickets/event_layout') ?>
<?= $this->section('content') ?>
<?php $url=site_url('tickets/eventos/'.$event['id']); ?>
<section class="tickets-hero ars-event-hero"><?= view('app/tickets/components/back_link',['href'=>site_url('tickets/eventos/'.$event['id']),'label'=>'Volver al evento']) ?><span class="tickets-kicker">EMISIÓN E IMPRESIÓN</span><h1><?= esc($event['name']) ?></h1><p>Generación segura de lotes. Vista previa PDF sin credenciales válidas. Impresión oficial por lote o rango. Las tarjetas deben activarse mediante venta o cortesía antes del ingreso.</p></section>
<div class="tickets-metrics"><?php foreach ($types as $type): ?><div><small><?= esc($type['name']) ?></small><strong><?= esc((string)$type['available']) ?> disponibles</strong><p><?= esc((string)$type['issued']) ?> emitidas / <?= esc((string)$type['quota']) ?> cuota</p></div><?php endforeach ?></div>
<section class="tickets-notice"><h2>Emitir lote</h2>
<?php if (!$ready): ?><p role="alert">Configura la clave de emisión en el entorno privado antes de continuar.</p><?php elseif ($event['status']!=='OPEN'): ?><p>El evento debe estar abierto para emitir entradas.</p><?php elseif (!array_filter($types,static fn($t)=>$t['available']>0)): ?><p>No hay cuota disponible.</p><?php else: ?>
<form data-ars-ajax="mutation" class="tickets-form" method="post" action="<?= esc($url.'/emision','attr') ?>" data-confirm-title="Confirmar emisión de lote" data-confirm-text="Generar lote" data-confirm="¿Confirmas la emisión del lote? Los correlativos no se reutilizan.">
<?= csrf_field() ?><input type="hidden" name="request_id" value="<?= esc($requestId,'attr') ?>">
<label>Tipo de entrada <select name="type_id" required><?php foreach ($types as $type): if ($type['available']>0): ?><option value="<?= esc((string)$type['id'],'attr') ?>"><?= esc($type['name']) ?> — <?= esc((string)$type['available']) ?> disponibles</option><?php endif;endforeach ?></select></label>
<label>Cantidad de tarjetas <input type="number" name="quantity" min="1" max="500" required></label>
<label class="tickets-check"><input type="checkbox" name="confirmed" value="yes" required> Confirmo la emisión definitiva de estos correlativos.</label><button>Generar lote</button></form><?php endif ?></section>
<?php if (auth()->user()->can('tickets.print') && $types): ?>
<section class="tickets-notice"><h2>Vista previa de impresión</h2><p>Documento de muestra, sin códigos de acceso reales.</p>
<form data-ars-ajax="download" data-download-kind="preview" class="tickets-form" method="post" action="<?= esc($url.'/emision/preview','attr') ?>"><?= csrf_field() ?>
<label>Tipo <select name="type_id"><?php foreach ($types as $type): ?><option value="<?= esc((string)$type['id'],'attr') ?>"><?= esc($type['name']) ?></option><?php endforeach ?></select></label>
<label>Formato <select name="format"><option value="single">Individual 4 × 6</option><option value="sheet">Pliego 12 × 18 (9 tarjetas)</option></select></label><button>Generar PDF de muestra</button></form></section>
<?php endif ?>
<section class="tickets-notice"><h2>Últimos lotes (hasta 100)</h2><?php if (!$batches): ?><p>Todavía no hay lotes.</p><?php endif ?>
<?php foreach ($batches as $batch): ?><article class="tickets-type"><h3>Lote #<?= esc((string)$batch['id']) ?> · <?= esc($batch['name']) ?></h3><p><?= esc((string)$batch['quantity']) ?> tarjetas · N.º <?= esc(str_pad((string)$batch['first_serial'],6,'0',STR_PAD_LEFT)) ?> a <?= esc(str_pad((string)$batch['last_serial'],6,'0',STR_PAD_LEFT)) ?></p><small><?= esc(\App\Services\Tickets\EventPolicy::local($batch['created_at'])) ?> (hora local)</small>
<?php if (auth()->user()->can('tickets.print')): ?>
<p class="tickets-batch-status">Pendientes de impresión: <strong><?= esc((string)($printCounts[$batch['id']]['CREATED']??0)) ?></strong> · PDF generado: <strong><?= esc((string)($printCounts[$batch['id']]['PRINTED']??0)) ?></strong></p>
<?php endif ?>
<?php if ($ready && $event['status']==='OPEN' && auth()->user()->can('tickets.print')): ?>
<details><summary>Imprimir o reimprimir tarjetas</summary>
<form data-ars-ajax="download" data-download-kind="official" class="tickets-form" method="post" action="<?= esc($url.'/emision/lotes/'.$batch['id'].'/imprimir','attr') ?>" data-ticket-print="true" data-csrf-name="<?= esc(csrf_token(),'attr') ?>" data-confirm="¿Confirmas la generación del PDF oficial? Custodia el documento; contiene credenciales reales.">
<?= csrf_field() ?>
<label>Formato <select name="format"><option value="sheet">Pliego láser 12 × 18</option><option value="single">Individual 4 × 6</option></select></label>
<label>Desde correlativo <input type="number" name="first" min="<?= esc((string)$batch['first_serial'],'attr') ?>" max="<?= esc((string)$batch['last_serial'],'attr') ?>" value="<?= esc((string)$batch['first_serial'],'attr') ?>" required></label>
<label>Hasta correlativo <input type="number" name="last" min="<?= esc((string)$batch['first_serial'],'attr') ?>" max="<?= esc((string)$batch['last_serial'],'attr') ?>" value="<?= esc((string)min($batch['last_serial'],$batch['first_serial']+99),'attr') ?>" required></label>
<label>Operación <select name="mode"><option value="PRINT">Primera impresión</option><option value="REPRINT">Reimpresión</option></select></label>
<label>Motivo (obligatorio para reimpresión) <input name="reason" maxlength="200"></label>
<label class="tickets-check"><input type="checkbox" name="confirmed" value="yes" required> Confirmo y custodiaré el PDF.</label>
<small>Máximo 100 tarjetas por solicitud. PRINT exige todas CREATED; REPRINT exige todas PRINTED.</small>
<p class="tickets-feedback" role="status" aria-live="polite" hidden></p><button>Generar PDF oficial</button></form></details>
<?php endif ?></article><?php endforeach ?></section>
<?php if (auth()->user()->can('tickets.print')): ?>
<section class="tickets-notice" id="historial-impresion"><h2>Historial de impresión oficial</h2><p>Últimos 100 trabajos de este evento. PDF generado no equivale a impresión física.</p>
<?php if (!$printJobs): ?><p>No hay trabajos registrados.</p><?php else: ?>
<div class="tickets-table-scroll"><table class="tickets-table"><thead><tr><th>Trabajo</th><th>Lote</th><th>Operación</th><th>Correlativos</th><th>Cantidad</th><th>Formato</th><th>Responsable</th><th>Fecha local</th><th>Motivo</th></tr></thead><tbody>
<?php foreach ($printJobs as $job): ?><tr><td>#<?= esc((string)$job['id']) ?></td><td>#<?= esc((string)$job['batch_id']) ?></td><td><?= $job['mode']==='REPRINT'?'Reimpresión':'Primera impresión' ?></td><td><?= esc(str_pad((string)$job['first_serial'],6,'0',STR_PAD_LEFT).' – '.str_pad((string)$job['last_serial'],6,'0',STR_PAD_LEFT)) ?></td><td><?= esc((string)$job['quantity']) ?></td><td><?= $job['format']==='sheet'?'Pliego':'Individual' ?></td><td><?= esc(($job['username']?:'Usuario').' #'.$job['actor_id']) ?></td><td><?= esc(str_replace('T',' ',\App\Services\Tickets\EventPolicy::local($job['created_at']))) ?></td><td><?= esc($job['reason']??'—') ?></td></tr><?php endforeach ?>
</tbody></table></div><?php endif ?></section>
<section class="tickets-notice"><h2>Historial de estados</h2><p>Últimas 100 transiciones a PDF generado. La reimpresión no altera el estado.</p>
<?php if (!$printHistory): ?><p>No hay transiciones registradas.</p><?php else: ?><div class="tickets-table-scroll"><table class="tickets-table"><thead><tr><th>Lote</th><th>Correlativo</th><th>Anterior</th><th>Nuevo</th><th>Usuario</th><th>Fecha local</th></tr></thead><tbody><?php foreach($printHistory as $h): ?><tr><td>#<?= esc((string)$h['batch_id']) ?></td><td><?= esc(str_pad((string)$h['serial_number'],6,'0',STR_PAD_LEFT)) ?></td><td><?= esc($h['from_status']) ?></td><td><?= esc($h['to_status']) ?></td><td>#<?= esc((string)$h['actor_id']) ?></td><td><?= esc(str_replace('T',' ',\App\Services\Tickets\EventPolicy::local($h['created_at']))) ?></td></tr><?php endforeach ?></tbody></table></div><?php endif ?></section>
<?php endif ?>
<?= $this->endSection() ?>
