<?php
declare(strict_types=1);
namespace Tests\Tickets;
use App\Services\Tickets\InventoryPagination;
use PHPUnit\Framework\TestCase;
final class InventoryPaginationTest extends TestCase
{
    public function testAllowedSizesAndFallback():void
    {
        foreach([10,25,50,100] as $size)self::assertSame($size,InventoryPagination::size((string)$size));
        foreach([null,[],0,'0','-1','101','25.5','abc'] as $value)self::assertSame(10,InventoryPagination::size($value));
    }
    public function testBoundaries():void
    {
        foreach([[0,10,'99',1,1,0],[1,10,'1',1,1,0],[10,10,'2',1,1,0],[11,10,'2',2,2,10],[100,10,'10',10,10,90],[101,100,'2',2,2,100],[125,25,'999',5,5,100],[125,25,'0',5,1,0],[125,25,[],5,1,0],[125,25,'-1',5,1,0]] as [$total,$size,$requested,$pages,$page,$offset]){
            self::assertSame(['pages'=>$pages,'page'=>$page,'offset'=>$offset],InventoryPagination::resolve($total,$size,$requested));
        }
    }
    public function testInvalidSize():void
    {
        $this->expectException(\InvalidArgumentException::class);
        InventoryPagination::resolve(100,0,'1');
    }
}
