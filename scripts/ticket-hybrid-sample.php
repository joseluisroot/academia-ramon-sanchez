<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/vendor/autoload.php';
require_once dirname(__DIR__).'/app/Services/Tickets/PrintLayout.php';
require_once dirname(__DIR__).'/app/Services/Tickets/Templates/HybridSampleRenderer.php';
$root=dirname(__DIR__);
$format=$argv[1]??'single';
try {
    $pdf=(new \App\Services\Tickets\Templates\HybridSampleRenderer())->render($root.'/resources/tickets/templates/gala-premios-2026/v1',$format);
    if(!str_starts_with($pdf,'%PDF-')) throw new RuntimeException('PDF inválido.');
    $path=$root.'/writable/ARS-hybrid-'.$format.'.pdf';
    if(file_put_contents($path,$pdf)===false) throw new RuntimeException('No se pudo guardar la muestra.');
    echo $path.PHP_EOL;
} catch(Throwable $e) { fwrite(STDERR,$e->getMessage().PHP_EOL); exit(1); }
