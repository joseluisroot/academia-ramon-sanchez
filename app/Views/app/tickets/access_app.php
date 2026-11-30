<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="theme-color" content="#071b49"><meta name="robots" content="noindex,nofollow"><title>ARS Access</title>
<link rel="manifest" href="<?= esc(site_url('tickets/acceso/manifest'),'attr') ?>">
<link rel="apple-touch-icon" href="<?= esc(site_url('tickets/acceso/icon/192').'?v=3','attr') ?>">
<link rel="stylesheet" href="<?= esc(base_url('assets/css/tickets.css?v=2'),'attr') ?>"><link rel="stylesheet" href="<?= esc(base_url('assets/css/tickets-scanner.css'),'attr') ?>">
<script defer src="<?= esc(base_url('assets/js/tickets-pwa.js?v=2'),'attr') ?>"></script></head><body class="tickets-page ars-scanner">
<header class="ars-header"><strong>ARS Access</strong><a href="<?= esc(url_to('logout'),'attr') ?>">Cerrar sesión</a></header>
<main class="ars-main" data-worker="<?= esc(site_url('tickets/acceso/worker'),'attr') ?>" data-worker-scope="<?= esc((rtrim(site_url('tickets'),'/').'/'),'attr') ?>">
<section class="ars-device-tools"><button type="button" id="ars-install">Instalar aplicación</button><p id="ars-device-status" role="status"></p></section>
<section class="tickets-notice"><h1>Eventos autorizados</h1><p>Selecciona un evento abierto para iniciar el lector.</p>
<?php foreach($events as $e): ?><article class="tickets-type"><h2><?= esc($e['name']) ?></h2><p><?= esc($e['venue']) ?> · <?= esc(\App\Services\Tickets\EventPolicy::local($e['starts_at'])) ?></p><a class="tickets-action" href="<?= esc(site_url('tickets/eventos/'.$e['id'].'/acceso/escaner'),'attr') ?>">Abrir lector QR</a></article><?php endforeach ?>
<?php if(!$events): ?><p>No tienes eventos abiertos autorizados.</p><?php endif ?>
<?= view('app/tickets/components/back_link',['href'=>site_url('tickets'),'label'=>'Volver a ARS Tickets']) ?></section></main></body></html>
