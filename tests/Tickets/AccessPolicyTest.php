<?php
declare(strict_types=1);
namespace Tests\Tickets;
use App\Services\Tickets\{AccessPolicy,TicketAvailability};
use PHPUnit\Framework\TestCase;
final class AccessPolicyTest extends TestCase
{
    public function testCredentials():void{
        $token=str_repeat('a',64);
        self::assertSame(['token_hash',hash('sha256',$token)],AccessPolicy::credential('ARS1:'.$token));
        self::assertSame(['manual_hash',hash('sha256','0123456789ABCDEF')],AccessPolicy::credential('0123-4567-89ab-cdef'));
        self::assertNull(AccessPolicy::credential('ARS-MUESTRA-NO-VALIDA'));
    }
    public function testPartial():void{self::assertFalse(AccessPolicy::consume(1,0,1,1));self::assertSame([0,1],AccessPolicy::remaining(1,1,1,0));self::assertTrue(AccessPolicy::consume(0,1,0,1));}
    public function testDuplicate():void{$this->expectException(\InvalidArgumentException::class);AccessPolicy::consume(1,0,0,1);}
    public function testZero():void{$this->expectException(\InvalidArgumentException::class);AccessPolicy::consume(0,0,1,1);}
    public function testWindow():void{$e=['status'=>'OPEN','access_from'=>'2026-12-18 22:00:00','access_to'=>'2026-12-19 02:00:00'];self::assertTrue(AccessPolicy::window($e,'2026-12-18 23:00:00'));self::assertFalse(AccessPolicy::window($e,'2026-12-18 21:00:00'));}
    public function testRoutes():void{self::assertTrue(TicketAvailability::allowsDuringPrelaunch('tickets/eventos/1/acceso','POST'));self::assertFalse(TicketAvailability::allowsDuringPrelaunch('tickets/eventos/1/acceso/configurar','GET'));}
}
