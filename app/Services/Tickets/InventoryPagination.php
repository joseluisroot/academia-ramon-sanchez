<?php
declare(strict_types=1);
namespace App\Services\Tickets;
final class InventoryPagination
{
    public static function size(mixed $value): int
    {
        return is_string($value)&&in_array($value,['10','25','50','100'],true)?(int)$value:10;
    }
    public static function resolve(int $total,int $size,mixed $requested): array
    {
        if($total<0||!in_array($size,[10,25,50,100],true))throw new \InvalidArgumentException('Paginación inválida.');
        $pages=max(1,intdiv($total,$size)+($total%$size===0?0:1));
        $page=max(1,min($pages,is_string($requested)&&ctype_digit($requested)?(int)$requested:1));
        return ['pages'=>$pages,'page'=>$page,'offset'=>($page-1)*$size];
    }
}
