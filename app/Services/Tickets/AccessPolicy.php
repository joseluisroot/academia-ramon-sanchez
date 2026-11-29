<?php
declare(strict_types=1);
namespace App\Services\Tickets;
use InvalidArgumentException;
final class AccessPolicy
{
    public static function credential(string $code):?array
    {
        $code=trim($code);
        if(preg_match('/^ARS1:([a-f0-9]{64})$/D',$code,$m))return ['token_hash',hash('sha256',$m[1])];
        $manual=strtoupper(str_replace(['-',' '],'',$code));
        if(preg_match('/^[0-9A-HJKMNP-TV-Z]{16}$/D',$manual))return ['manual_hash',hash('sha256',$manual)];
        return null;
    }
    public static function window(array $event,string $now):bool{return $event['status']==='OPEN' && $now>=$event['access_from'] && $now<=$event['access_to'];}
    public static function remaining(int $maxA,int $maxS,int $usedA,int $usedS):array
    {
        if(min($maxA,$maxS,$usedA,$usedS)<0 || $usedA>$maxA || $usedS>$maxS)throw new \RuntimeException('Consumo inconsistente.');
        return [$maxA-$usedA,$maxS-$usedS];
    }
    public static function consume(int $a,int $s,int $remainingA,int $remainingS):bool
    {
        if($a<0 || $s<0 || $a+$s===0 || $a>$remainingA || $s>$remainingS)throw new InvalidArgumentException('La cantidad supera los beneficios disponibles o es cero.');
        return $a===$remainingA && $s===$remainingS;
    }
}
