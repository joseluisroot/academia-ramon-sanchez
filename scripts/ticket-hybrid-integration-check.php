<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
$root=dirname(__DIR__).DIRECTORY_SEPARATOR;
if(!defined('ROOTPATH'))define('ROOTPATH',$root);
if(!defined('FCPATH'))define('FCPATH',$root.'public'.DIRECTORY_SEPARATOR);
require $root.'vendor/autoload.php';
use App\Services\Tickets\TicketPdf;
use App\Services\Tickets\EventPolicy;
$event=['name'=>'Gala de Premios 2026','starts_at'=>EventPolicy::utc('2026-12-18T17:00'),'venue'=>'Casa Comunal de la colonia Sitio del Niño'];
$type=['graphic_template'=>'gala-premios-2026-v1','name'=>'Entrada general','price'=>'10.00','adult_qty'=>1,'student_qty'=>1];
chdir(FCPATH);
try{
    foreach(['single'=>1,'sheet'=>9] as $format=>$count){
        $cards=[];for($i=1;$i<=$count;$i++)$cards[]=['serial'=>$i];
        $pdf=(new TicketPdf())->render($event,$type,$cards,$format,true);
        if(!str_starts_with($pdf,'%PDF-'))throw new RuntimeException('PDF inválido.');
        $path=$root.'writable/ARS-hybrid-check-'.$format.'.pdf';
        if(file_put_contents($path,$pdf)===false)throw new RuntimeException('No se pudo guardar la muestra.');
        echo "OK {$format}: {$path}".PHP_EOL;
    }
}catch(Throwable $e){fwrite(STDERR,$e::class.': '.$e->getMessage().' '.$e->getFile().':'.$e->getLine().PHP_EOL);exit(1);}
