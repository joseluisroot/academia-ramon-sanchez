<?php
declare(strict_types=1);
namespace App\Services\Tickets;
use InvalidArgumentException;
final class PrintPolicy
{
    public const MAX_CARDS=100;
    public static function validate(string $status,string $mode,string $format,int $first,int $last,int $batchFirst,int $batchLast,string $reason):void
    {
        PrintLayout::page($format);
        if($status!=='OPEN') throw new InvalidArgumentException('Solo se generan PDF oficiales para eventos abiertos.');
        if(!in_array($mode,['PRINT','REPRINT'],true)) throw new InvalidArgumentException('Operación inválida.');
        if($first<1 || $last<$first || $first<$batchFirst || $last>$batchLast || $last-$first+1>self::MAX_CARDS) throw new InvalidArgumentException('Rango inválido; máximo 100 tarjetas dentro del lote.');
        if(mb_strlen($reason)>200 || ($mode==='REPRINT' && trim($reason)==='')) throw new InvalidArgumentException('Indica un motivo de reimpresión de hasta 200 caracteres.');
    }
    public static function assertStatus(string $mode,string $status):void
    {
        if(!in_array($mode,['PRINT','REPRINT'],true) || $status!==($mode==='PRINT'?'CREATED':'PRINTED')) throw new InvalidArgumentException('El rango incluye entradas con estado incompatible. Separa las creadas de las impresas.');
    }
}
