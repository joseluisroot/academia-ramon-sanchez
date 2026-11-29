<?php
declare(strict_types=1);
namespace Tests\Tickets;
use App\Services\Tickets\{CommercePolicy,TicketAvailability};
use PHPUnit\Framework\TestCase;
final class CommercePolicyTest extends TestCase
{
    public function testLifecycle():void{
        self::assertSame('ASSIGNED',CommercePolicy::next('assign','PRINTED'));
        self::assertSame('PRINTED',CommercePolicy::next('return','ASSIGNED'));
        self::assertSame('SOLD',CommercePolicy::next('sale','ASSIGNED'));
        self::assertSame('SOLD',CommercePolicy::next('sale','PRINTED'));
        self::assertSame('SOLD',CommercePolicy::next('courtesy','PRINTED'));
    }
    public function testNoDuplicateSale():void{$this->expectException(\InvalidArgumentException::class);CommercePolicy::next('sale','SOLD');}
    public function testNoUnprintedSale():void{$this->expectException(\InvalidArgumentException::class);CommercePolicy::next('sale','CREATED');}
    public function testNoSoldReturn():void{$this->expectException(\InvalidArgumentException::class);CommercePolicy::next('return','SOLD');}
    public function testMoney():void{self::assertSame(1005,CommercePolicy::cents('10.05'));self::assertSame('10.05',CommercePolicy::money(1005));}
    public function testOverpayment():void{$this->expectException(\InvalidArgumentException::class);CommercePolicy::settlement(1001,1000);}
    public function testRange():void{$this->expectException(\InvalidArgumentException::class);CommercePolicy::range(1,101);}
    public function testRoutes():void{self::assertTrue(TicketAvailability::allowsDuringPrelaunch('tickets/eventos/1/ventas','GET'));self::assertTrue(TicketAvailability::allowsDuringPrelaunch('tickets/eventos/1/ventas','POST'));self::assertFalse(TicketAvailability::allowsDuringPrelaunch('tickets/eventos/1/ventas','DELETE'));}
}
