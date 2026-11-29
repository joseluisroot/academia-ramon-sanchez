<?php
declare(strict_types=1);
namespace App\Services\Tickets;
use InvalidArgumentException;
final class CommercePolicy
{
    public static function next(string $action,string $status):string
    {
        return match(true){
            $action==='assign' && $status==='PRINTED'=>'ASSIGNED',
            $action==='return' && $status==='ASSIGNED'=>'PRINTED',
            in_array($action,['sale','courtesy'],true) && in_array($status,['PRINTED','ASSIGNED'],true)=>'SOLD',
            default=>throw new InvalidArgumentException('El estado de la tarjeta no permite esta operación.'),
        };
    }
    public static function cents(string $amount):int
    {
        if(!preg_match('/^[0-9]{1,10}(?:\.[0-9]{1,2})?$/D',$amount))throw new InvalidArgumentException('Importe inválido.');
        $p=explode('.',$amount);return (int)$p[0]*100+(int)str_pad($p[1]??'',2,'0');
    }
    public static function money(int $cents):string {return intdiv($cents,100).'.'.str_pad((string)($cents%100),2,'0',STR_PAD_LEFT);}
    public static function range(int $first,int $last):void {if($first<1 || $last<$first || $last-$first>=100)throw new InvalidArgumentException('Rango inválido; máximo 100 tarjetas.');}
    public static function settlement(int $amount,int $due):void {if($amount<=0 || $amount>$due)throw new InvalidArgumentException('El importe debe ser positivo y no superar el saldo pendiente.');}
}
