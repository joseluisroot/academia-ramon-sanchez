<?php
declare(strict_types=1);
namespace Tests\Tickets;
use App\Services\Tickets\{TicketClock,AccessPolicy};
use PHPUnit\Framework\TestCase;
final class TicketClockTest extends TestCase
{
    public function testLocalTime():void
    {
        $now=TicketClock::resolve('development',true,'ars_qa','ars_qa',6,6,'2026-12-18 17:30:00');
        self::assertSame('2026-12-18 23:30:00',$now);
        $event=['status'=>'OPEN','access_from'=>'2026-12-18 22:00:00','access_to'=>'2026-12-19 02:00:00'];
        self::assertTrue(AccessPolicy::window($event,$now));
        $event['status']='DRAFT';
        self::assertFalse(AccessPolicy::window($event,$now));
    }
    public function testDisabledAndProduction():void
    {
        self::assertNull(TicketClock::resolve('development',false,'ars_qa','ars_qa',6,6,''));
        self::assertNull(TicketClock::resolve('production',true,'ars_qa','ars_qa',6,6,'2026-12-18 17:30:00'));
        self::assertNull(TicketClock::resolve('development',true,'ars_qa','ars_qa',7,6,'2026-12-18 17:30:00'));
    }
    public function testWrongDatabase():void
    {
        $this->expectException(\InvalidArgumentException::class);
        TicketClock::resolve('development',true,'ars','ars_qa',6,6,'2026-12-18 17:30:00');
    }
    public function testExplicitDatabaseWithoutQaSuffix():void
    {
        self::assertSame('2026-12-18 23:30:00',TicketClock::resolve('development',true,'academia_ramon_sanchez','academia_ramon_sanchez',6,6,'2026-12-18 17:30:00'));
    }
    public function testEmptyDatabase():void
    {
        $this->expectException(\InvalidArgumentException::class);
        TicketClock::resolve('development',true,'','',6,6,'2026-12-18 17:30:00');
    }
    public function testInvalidDate():void
    {
        $this->expectException(\InvalidArgumentException::class);
        TicketClock::resolve('testing',true,'ars_qa','ars_qa',6,6,'2026-02-30 17:30:00');
    }
    public function testClosureUsesSimulatedTimeButPreservesFinancialBlockers():void
    {
        $summary=['assigned'=>0,'due'=>0,'incidents'=>0,'inconsistent'=>0];
        $end='2026-12-19 02:00:00';
        $before=TicketClock::resolve('development',true,'academia_ramon_sanchez','academia_ramon_sanchez',5,5,'2026-12-18 17:30:00');
        $after=TicketClock::resolve('development',true,'academia_ramon_sanchez','academia_ramon_sanchez',5,5,'2026-12-19 08:00:00');
        self::assertNotEmpty(\App\Services\Tickets\SupervisionPolicy::blockers($summary,$before,$end));
        self::assertSame([], \App\Services\Tickets\SupervisionPolicy::blockers($summary,$after,$end));
        $summary['due']=4000;
        self::assertSame(['Existen saldos de responsables pendientes.'],\App\Services\Tickets\SupervisionPolicy::blockers($summary,$after,$end));
    }
}
