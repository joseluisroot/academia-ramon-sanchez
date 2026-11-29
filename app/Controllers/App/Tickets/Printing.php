<?php
declare(strict_types=1);
namespace App\Controllers\App\Tickets;
use App\Controllers\BaseController;
use App\Services\Tickets\{TicketAvailability,TicketSecrets,TicketPdf,PrintingService};
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;
use Throwable;
final class Printing extends BaseController
{
    public function create(int $id,int $batch):ResponseInterface
    {
        $response=$this->response->setHeader('Cache-Control','no-store, private, max-age=0')->setHeader('X-Robots-Tag','noindex, nofollow')->setHeader('X-Content-Type-Options','nosniff');
        if(!TicketAvailability::enabled()) return $response->setStatusCode(404)->setBody('Página no disponible.');
        $user=auth()->user();
        if(!$user || !$user->inGroup('institutional_admin') || !$user->can('tickets.access') || !$user->can('tickets.print')) return $response->setStatusCode(403)->setBody('Acceso no autorizado.');
        try{
            $format=$this->request->getPost('format');$mode=$this->request->getPost('mode');$reason=$this->request->getPost('reason')??'';
            $first=filter_var($this->request->getPost('first'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            $last=filter_var($this->request->getPost('last'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if(!is_string($format)||!is_string($mode)||!is_string($reason)||!$first||!$last||$this->request->getPost('confirmed')!=='yes') throw new InvalidArgumentException('Completa y confirma la solicitud.');
            $result=(new PrintingService(db_connect(),new TicketSecrets((string)env('ARS_TICKETS_KEY','')),new TicketPdf()))->generate($id,$batch,(int)auth()->id(),$format,$mode,$first,$last,trim($reason));
            if(!$this->request->isAJAX())session()->setFlashdata('message','PDF oficial generado. Trabajo #'.$result['job'].'. Consulta el historial para confirmar la operación.');
            return $response->setContentType('application/pdf')->setHeader('Content-Disposition','attachment; filename="ARS-lote-'.$batch.'-trabajo-'.$result['job'].'.pdf"')->setBody($result['pdf']);
        }catch(InvalidArgumentException $e){
            if($this->request->isAJAX()) return $response->setStatusCode(422)->setJSON(['message'=>$e->getMessage(),'csrf'=>csrf_hash()]);
            return redirect()->to(site_url('tickets/eventos/'.$id.'/emision'))->with('error',$e->getMessage())->setHeader('Cache-Control','no-store, private');
        }catch(Throwable $e){
            log_message('error','ARS Tickets official print failed: {class}',['class'=>$e::class]);
            if($this->request->isAJAX()) return $response->setStatusCode(503)->setJSON(['message'=>'No se pudo generar el PDF oficial. Consulta el historial antes de reintentar.','csrf'=>csrf_hash()]);
            return redirect()->to(site_url('tickets/eventos/'.$id.'/emision'))->with('error','No se pudo generar el PDF oficial. Verifica configuración y consulta el historial antes de reintentar.')->setHeader('Cache-Control','no-store, private');
        }
    }
}
