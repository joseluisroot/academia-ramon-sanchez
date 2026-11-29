<?php
declare(strict_types=1);
namespace Tests\Tickets;
use App\Services\Tickets\{SupervisionPolicy,TicketAvailability};
use PHPUnit\Framework\TestCase;
final class SupervisionPolicyTest extends TestCase
{
    public function testPartialRejected():void{$this->expectException(\InvalidArgumentException::class);SupervisionPolicy::cancellation('SOLD',1,1000,1000,'ref');}
    public function testRefundRequired():void{$this->expectException(\InvalidArgumentException::class);SupervisionPolicy::cancellation('SOLD',0,1000,1000,'');}
    public function testSettledRejected():void{$this->expectException(\InvalidArgumentException::class);SupervisionPolicy::cancellation('SOLD',0,1000,0,'ref');}
    public function testBlockers():void{$s=['assigned'=>1,'due'=>100,'incidents'=>1,'inconsistent'=>1];self::assertCount(5,SupervisionPolicy::blockers($s,'2026-12-18','2026-12-19'));self::assertSame([],SupervisionPolicy::blockers(array_fill_keys(array_keys($s),0),'2026-12-20','2026-12-19'));}
    public function testCsv():void{self::assertSame("'=1+1",SupervisionPolicy::csv('=1+1'));self::assertSame('Ana',SupervisionPolicy::csv('Ana'));}
    public function testRoutes():void{self::assertTrue(TicketAvailability::allowsDuringPrelaunch('tickets/eventos/1/supervision','POST'));self::assertFalse(TicketAvailability::allowsDuringPrelaunch('tickets/eventos/1/supervision/exportar','POST'));}
}
