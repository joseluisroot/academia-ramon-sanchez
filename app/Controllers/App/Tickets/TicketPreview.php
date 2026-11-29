<?php
declare(strict_types=1);
namespace App\Controllers\App\Tickets;
use App\Controllers\BaseController;
use App\Services\Tickets\{TicketAvailability,TicketPdf,PrintLayout};
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;
final class TicketPreview extends BaseController
{
    public function create(int $id): ResponseInterface
    {
        $response=$this->response->setHeader('Cache-Control','no-store, private, max-age=0')->setHeader('X-Robots-Tag','noindex, nofollow')->setHeader('X-Content-Type-Options','nosniff')->setHeader('X-ARS-CSRF',csrf_hash());
        if (!TicketAvailability::enabled()) return $response->setStatusCode(404)->setBody('Página no disponible.');
        $user=auth()->user();
        if (!$user || !$user->inGroup('institutional_admin') || !$user->can('tickets.access') || !$user->can('tickets.print')) return $response->setStatusCode(403)->setBody('Acceso no autorizado.');
        $typeId=filter_var($this->request->getPost('type_id'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $format=$this->request->getPost('format');
        if (!$typeId || !is_string($format) || !in_array($format,['single','sheet'],true)) return $response->setStatusCode(400)->setBody('Selección inválida.');
        $db=db_connect();
        $event=$db->table('events')->where('id',$id)->get()->getRowArray();
        $type=$db->table('ticket_types')->where(['id'=>$typeId,'event_id'=>$id])->get()->getRowArray();
        if (!$event || !$type) return $response->setStatusCode(404)->setBody('Evento o tipo inexistente.');
        try {
            [,,$count]=PrintLayout::page($format);
            $cards=[];for($i=1;$i<=$count;$i++) $cards[]=['serial'=>$i];
            $design=\App\Services\Tickets\Templates\TemplateRegistry::key($type);
            $pdf=(new TicketPdf())->render($event,$type,$cards,$format,true);
            return $response->setContentType('application/pdf')->setHeader('Content-Disposition','attachment; filename="ARS-muestra-'.$design.'-tipo-'.$typeId.'-'.$format.'.pdf"')->setHeader('X-ARS-Template',$design)->setBody($pdf);
        } catch(\InvalidArgumentException $e) {
            return $response->setStatusCode(422)->setContentType('text/plain')->setBody($e->getMessage());
        } catch(Throwable $e) {
            $incident=bin2hex(random_bytes(5));
            log_message('error', 'ARS Tickets PDF preview failed [{incident}]: {class} - {message} en {file}:{line}', [
                'incident'=>$incident,
                'class'   => $e::class,
                'message' => $e->getMessage(),
                'file'    => $e->getFile(),
                'line'    => $e->getLine(),
            ]);

            return $response
                ->setStatusCode(503)
                ->setContentType('text/plain')
                ->setBody('No se pudo generar la muestra. Referencia: '.$incident.(ENVIRONMENT==='development'?' — '.$e::class.': '.$e->getMessage():'. Consulta el registro de errores.'));
        }
    }
}
