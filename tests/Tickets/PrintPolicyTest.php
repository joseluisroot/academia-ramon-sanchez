<?php
declare(strict_types=1);
namespace Tests\Tickets;
use App\Services\Tickets\{PrintPolicy,TicketAvailability};
use PHPUnit\Framework\TestCase;
final class PrintPolicyTest extends TestCase
{
    public function testValidRange():void {
        PrintPolicy::validate('OPEN','PRINT','sheet',1,100,1,100,'');
        PrintPolicy::assertStatus('PRINT','CREATED');
        PrintPolicy::assertStatus('REPRINT','PRINTED');
        self::assertTrue(true);
    }
    public function testMixedStatesRejected():void {
        $this->expectException(\InvalidArgumentException::class);PrintPolicy::assertStatus('PRINT','PRINTED');
    }
    public function testSoldCannotReprint():void {
        $this->expectException(\InvalidArgumentException::class);PrintPolicy::assertStatus('REPRINT','SOLD');
    }
    public function testReasonRequired():void {
        $this->expectException(\InvalidArgumentException::class);PrintPolicy::validate('OPEN','REPRINT','single',1,1,1,100,'');
    }
    public function testOutOfRange():void {
        $this->expectException(\InvalidArgumentException::class);PrintPolicy::validate('OPEN','PRINT','sheet',1,101,1,500,'');
    }
    public function testClosed():void {
        $this->expectException(\InvalidArgumentException::class);PrintPolicy::validate('CLOSED','PRINT','sheet',1,1,1,100,'');
    }
    public function testRoute():void {
        self::assertTrue(TicketAvailability::allowsDuringPrelaunch('tickets/eventos/1/emision/lotes/2/imprimir','POST'));
        self::assertFalse(TicketAvailability::allowsDuringPrelaunch('tickets/eventos/1/emision/lotes/2/imprimir','GET'));
        self::assertFalse(TicketAvailability::allowsDuringPrelaunch('tickets/eventos/1/emision/lotes/2/imprimir/extra','POST'));
    }
}
