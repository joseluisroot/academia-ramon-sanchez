<?php
declare(strict_types=1);
namespace App\Services\Tickets;
use InvalidArgumentException;
final class SupervisionPolicy
{
    public static function cancellation(string $status,int $admitted,int $amount,int $due,string $reference):void
    {
        if(!in_array($status,['CREATED','PRINTED','ASSIGNED','SOLD'],true)||$admitted!==0)throw new InvalidArgumentException('No se puede anular una tarjeta utilizada, parcialmente consumida o ya anulada.');
        if($amount>0 && (trim($reference)==='' || $due<$amount))throw new InvalidArgumentException('El reembolso completo requiere comprobante y saldo suficiente sin liquidar. Si ya se liquidó, registra una incidencia.');
    }
    public static function blockers(array $s,string $now,string $end):array
    {
        $b=[];if($now<=$end)$b[]='La ventana de ingreso todavía no ha finalizado.';
        if($s['assigned']!==0)$b[]='Hay tarjetas asignadas sin devolver.';
        if($s['due']!==0)$b[]='Existen saldos de responsables pendientes.';
        if($s['incidents']!==0)$b[]='Hay incidencias abiertas.';
        if($s['inconsistent']!==0)$b[]='Existen inconsistencias entre ventas y estados.';
        return $b;
    }
    public static function csv(string $value):string
    {
        return preg_match('/^[\s\x00-\x1f]*[=+\-@]/u',$value)||preg_match('/^[\t\r\n]/',$value)?"'".$value:$value;
    }
}
