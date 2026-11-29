<?= $this->extend('app/tickets/event_layout') ?>
<?= $this->section('content') ?>
<div class="ars-page-heading"><p class="ars-eyebrow">Espacio de trabajo</p><h1>Bienvenido, <?= esc($username) ?></h1><p>Gestión de entradas, ventas y control de acceso de la Academia Ramón Sánchez.</p></div>
<div class="ars-overview ars-workspace-grid">
<?php if($canManageEvents): ?><section class="tickets-notice"><h2>Administración de eventos</h2><p>Configura eventos, emite tarjetas y supervisa las operaciones.</p><a class="tickets-action" href="<?= esc(site_url('tickets/eventos'),'attr') ?>">Administrar eventos</a></section><?php endif ?>
<section class="tickets-notice"><h2>ARS Access</h2><p>Abre el lector exclusivo de cada evento autorizado.</p><?php foreach($accessEvents as $item): ?><p><a class="ars-text-action" href="<?= esc(site_url('tickets/eventos/'.$item['id'].'/acceso/escaner'),'attr') ?>"><?= esc($item['name']) ?> — Abrir lector</a></p><?php endforeach ?><?php if(!$accessEvents): ?><p>No hay eventos abiertos autorizados para tu cuenta.</p><?php endif ?></section></div>
<?= $this->endSection() ?>
