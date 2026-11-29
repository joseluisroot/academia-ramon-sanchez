<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Eventos · ARS Tickets</title>
<link rel="stylesheet" href="<?= esc(base_url('assets/css/tickets.css'),'attr') ?>">
<script defer src="<?= esc(base_url('assets/js/tickets-events.js'),'attr') ?>"></script></head><body class="tickets-page"><header class="tickets-header"><div class="tickets-shell tickets-header-inner"><div class="tickets-brand"><img src="<?= esc(base_url('assets/img/brand/escudo-oficial.svg'),'attr') ?>" width="48" height="48" alt="Escudo"><strong>ARS Tickets</strong></div><a class="tickets-exit" href="<?= esc(site_url('tickets'),'attr') ?>">Panel</a></div></header>
<main class="tickets-shell tickets-main">
<?php $navUser=auth()->user(); ?>
<nav class="tickets-nav" aria-label="Navegación de eventos"><a href="<?= esc(site_url('tickets'),'attr') ?>">Panel</a>
<?php if($navUser && $navUser->inGroup('institutional_admin') && $navUser->can('events.manage')): ?><a href="<?= esc(site_url('tickets/eventos'),'attr') ?>">Eventos</a>
<?php if(isset($event['id'])): $navBase=site_url('tickets/eventos/'.$event['id']); foreach([''=>'Configuración','/emision'=>'Emisión e impresión','/ventas'=>'Distribución y ventas','/acceso'=>'Control de acceso','/supervision'=>'Dashboard y reportes'] as $suffix=>$label): ?><a href="<?= esc($navBase.$suffix,'attr') ?>"><?= esc($label) ?></a><?php endforeach; endif; endif; ?></nav>
<?php foreach (['message','error'] as $key): if (session($key)): ?><p class="tickets-notice tickets-feedback <?= $key==='error'?'is-error':'is-success' ?>" role="<?= $key==='error'?'alert':'status' ?>"><?= esc(session($key)) ?></p><?php endif; endforeach ?>
<?= $this->renderSection('content') ?></main></body></html>
