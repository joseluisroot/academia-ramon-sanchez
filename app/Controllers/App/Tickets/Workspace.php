<?php

declare(strict_types=1);

namespace App\Controllers\App\Tickets;

use App\Controllers\BaseController;
use App\Services\Tickets\TicketAvailability;
use CodeIgniter\HTTP\ResponseInterface;

final class Workspace extends BaseController
{
    public function index(): ResponseInterface
    {
        $response = $this->response
            ->setHeader('Cache-Control', 'no-store, private, max-age=0')
            ->setHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        if (! TicketAvailability::enabled()) {
            return $response->setStatusCode(404)->setBody('Página no disponible.');
        }

        $user = auth()->user();
        if ($user === null || ! $user->can('tickets.access')) {
            return $response->setStatusCode(403)->setBody('Acceso no autorizado a ARS Tickets.');
        }

        $events=[];
        if ($user->can('tickets.validate')) {
            $query=db_connect()->table('events e')->select('e.id,e.name,e.status,e.venue,e.starts_at,e.access_from,e.access_to')->where('e.status','OPEN');
            if (!($user->inGroup('institutional_admin') && $user->can('events.manage'))) $query->join('event_users eu','eu.event_id=e.id')->where(['eu.user_id'=>(int)auth()->id(),'eu.capability'=>'tickets.validate','eu.revoked_at'=>null]);
            $events=$query->orderBy('e.starts_at')->get()->getResultArray();
        }
        $canManage = $user->inGroup('institutional_admin') && $user->can('events.manage');
        $counts = [];
        $recent = [];
        if ($canManage) {
            $db = db_connect();
            foreach ($db->table('events')->select('status, COUNT(*) AS quantity')->groupBy('status')->get()->getResultArray() as $row) {
                $counts[$row['status']] = (int) $row['quantity'];
            }
            $recent = $db->table('events')->select('id,name,status,venue,starts_at,capacity')->orderBy('starts_at','DESC')->limit(5)->get()->getResultArray();
        }
        return $response->setBody(view('app/tickets/workspace', [
            'accessEvents' => $events,
            'canManageEvents' => $canManage,
            'eventCounts' => $counts,
            'recentEvents' => $recent,
            'canValidate' => $user->can('tickets.validate'),
            'username' => (string) ($user->username ?? 'Operador'),
        ]));
    }
}
