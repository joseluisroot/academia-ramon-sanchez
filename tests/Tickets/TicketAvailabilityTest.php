<?php

declare(strict_types=1);

namespace Tests\Tickets;

use App\Services\Tickets\TicketAvailability;
use CodeIgniter\Test\CIUnitTestCase;

final class TicketAvailabilityTest extends CIUnitTestCase
{
    public function testFlagFailsClosed(): void
    {
        foreach ([false, null, '', 'false', 'yes', '1', 1, 'invalid'] as $value) {
            $this->assertFalse(TicketAvailability::parseFlag($value));
        }
        $this->assertTrue(TicketAvailability::parseFlag(true));
        $this->assertTrue(TicketAvailability::parseFlag(' true '));
    }

    public function testScannerAllowsOnlyExactGetRoute(): void
    {
        $this->assertTrue(TicketAvailability::allowsDuringPrelaunch('tickets/eventos/3/acceso/escaner','GET'));
        $this->assertTrue(TicketAvailability::allowsDuringPrelaunch('tickets/eventos/123/acceso/escaner','GET'));
        foreach (['POST','PUT','DELETE','PATCH'] as $method) {
            $this->assertFalse(TicketAvailability::allowsDuringPrelaunch('tickets/eventos/3/acceso/escaner',$method));
        }
        foreach (['tickets/eventos/0/acceso/escaner','tickets/eventos/abc/acceso/escaner','tickets/eventos/3/acceso/escaner/extra'] as $path) {
            $this->assertFalse(TicketAvailability::allowsDuringPrelaunch($path,'GET'));
        }
    }

    public function testStablePwaRoutes(): void
    {
        foreach (['tickets/acceso','tickets/acceso/manifest','tickets/acceso/worker','tickets/acceso/icon/192','tickets/acceso/icon/512'] as $path) {
            $this->assertTrue(TicketAvailability::allowsDuringPrelaunch($path,'GET'));
            $this->assertFalse(TicketAvailability::allowsDuringPrelaunch($path,'POST'));
        }
        $this->assertFalse(TicketAvailability::allowsDuringPrelaunch('tickets/acceso/icon/999','GET'));
    }

    public function testPwaRoutesAreReadOnlyDuringPrelaunch(): void
    {
        foreach (['manifest','worker'] as $route) {
            $path='tickets/eventos/5/acceso/'.$route;
            $this->assertTrue(TicketAvailability::allowsDuringPrelaunch($path,'GET'));
            $this->assertFalse(TicketAvailability::allowsDuringPrelaunch($path,'POST'));
            $this->assertFalse(TicketAvailability::allowsDuringPrelaunch($path.'/extra','GET'));
        }
    }

    public function testOnlyExplicitRoutesAndMethodsAreAllowed(): void
    {
        foreach ([['tickets','GET'], ['login','POST'], ['logout','GET'], ['auth/a/verify','POST']] as [$path,$method]) {
            $this->assertTrue(TicketAvailability::allowsDuringPrelaunch($path,$method));
        }
        foreach ([['tickets','POST'], ['tickets/admin','GET'], ['app','GET'], ['app/atletas','GET'], ['app/atletas','POST'], ['register','POST'], ['activar-cuenta/token','GET'], ['login/extra','GET'], ['logout','POST']] as [$path,$method]) {
            $this->assertFalse(TicketAvailability::allowsDuringPrelaunch($path,$method));
        }
    }
}
