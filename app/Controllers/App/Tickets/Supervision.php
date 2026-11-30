<?php
declare(strict_types=1);
namespace App\Controllers\App\Tickets;
use App\Controllers\BaseController;
use App\Services\Tickets\{SupervisionService,SupervisionPolicy,TicketAvailability,EventPolicy};
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;
use Throwable;
final class Supervision extends BaseController
{
    private function mutationResult(string $url,string $message,int $status):ResponseInterface
    {
        if($this->request->isAJAX())return $this->response->setStatusCode($status)->setHeader('Cache-Control','no-store, private')->setJSON(['ok'=>$status===200,'message'=>$message,'url'=>$url,'csrf'=>csrf_hash()]);
        return redirect()->to($url)->with($status===200?'message':'error',$message)->setHeader('Cache-Control','no-store, private');
    }
    private function guard():?ResponseInterface
    {
        $this->response->setHeader('Cache-Control','no-store, private, max-age=0')->setHeader('X-Robots-Tag','noindex,nofollow');
        if(!TicketAvailability::enabled())return $this->response->setStatusCode(404)->setBody('Página no disponible.');
        $u=auth()->user();
        if(!$u||!$u->inGroup('institutional_admin')||!$u->can('tickets.access')||!$u->can('tickets.report')||!$u->can('tickets.supervise')||!$u->can('events.manage'))return $this->response->setStatusCode(403)->setBody('Acceso no autorizado.');
        return null;
    }
    public function index(int $id):ResponseInterface
    {
        if($d=$this->guard())return $d;
        $db=db_connect();$event=$db->table('events')->where('id',$id)->get()->getRowArray();
        if(!$event)return $this->response->setStatusCode(404)->setBody('Evento inexistente.');
        $qa=null;$qaError=null;
        try{$qa=\App\Services\Tickets\TicketClock::simulated($db,$id);}catch(InvalidArgumentException $ex){$qaError=$ex->getMessage();}
        $s=(new SupervisionService($db))->summary($id);$blockers=SupervisionPolicy::blockers($s,$qa??gmdate('Y-m-d H:i:s'),$event['access_to']);
        if($qaError!==null)$blockers[]=$qaError;
        $incidents=$db->table('ticket_incidents i')->select('i.*,t.serial_number')->join('tickets t','t.id=i.ticket_id','left')->where('i.event_id',$id)->orderBy('i.status')->orderBy('i.id','DESC')->limit(100)->get()->getResultArray();
        $cancellations=$db->table('ticket_cancellations c')->select('c.*,t.serial_number')->join('tickets t','t.id=c.ticket_id')->where('c.event_id',$id)->orderBy('c.id','DESC')->limit(100)->get()->getResultArray();
        $closure=$db->table('ticket_event_closures')->where('event_id',$id)->get()->getRowArray();
        $history=$db->table('ticket_status_history h')->select('h.from_status,h.to_status,h.reason,h.actor_id,h.created_at,t.serial_number')->join('tickets t','t.id=h.ticket_id')->where('t.event_id',$id)->orderBy('h.id','DESC')->limit(100)->get()->getResultArray();
        return $this->response->setBody(view('app/tickets/supervision',compact('event','s','blockers','incidents','cancellations','closure','history','qa')));
    }
    public function mutate(int $id):ResponseInterface
    {
        if($d=$this->guard())return $d;
        $url=site_url('tickets/eventos/'.$id.'/supervision');
        try{
            $action=$this->request->getPost('action');$note=$this->request->getPost('note');$ref=$this->request->getPost('reference')??'';$target=$this->request->getPost('target')??'0';
            if(!is_string($action)||!is_string($note)||!is_string($ref)||!is_string($target)||!ctype_digit($target)||strlen($target)>10||$this->request->getPost('confirmed')!=='yes')throw new InvalidArgumentException('Completa y confirma los datos.');
            if($action==='cancel'&&!auth()->user()->can('tickets.cancel'))throw new InvalidArgumentException('No tienes permiso para anular.');
            (new SupervisionService(db_connect()))->execute($id,(int)auth()->id(),$action,(int)$target,trim($note),trim($ref));
            return $this->mutationResult($url,'Operación registrada.',200);
        }catch(InvalidArgumentException $ex){return $this->mutationResult($url,$ex->getMessage(),422);}
        catch(Throwable $ex){log_message('error','ARS supervision failed: {class}',['class'=>$ex::class]);return $this->mutationResult($url,'No se pudo registrar la operación. Consulta el historial antes de reintentar.',503);}
    }
    public function export(int $id):ResponseInterface
    {
        if($d=$this->guard())return $d;
        $db=db_connect();$event=$db->table('events')->where('id',$id)->get()->getRowArray();
        if(!$event)return $this->response->setStatusCode(404)->setBody('Evento inexistente.');
        $kind=$this->request->getGet('tipo')??'inventario';
        if(!is_string($kind))return $this->response->setStatusCode(400);
        $q=match($kind){
            'inventario'=>$db->table('tickets t')->select('t.serial_number,t.status,tt.name,tt.price')->join('ticket_types tt','tt.id=t.type_id')->where('t.event_id',$id)->orderBy('t.serial_number'),
            'ventas'=>$db->table('ticket_sales s')->select('t.serial_number,s.buyer_name,s.amount,s.method,s.created_at,c.refund_amount,v.name AS seller')->join('tickets t','t.id=s.ticket_id')->join('ticket_cancellations c','c.ticket_id=t.id','left')->join('ticket_sellers v','v.id=s.seller_id','left')->where('t.event_id',$id)->orderBy('s.id'),
            'asistencia'=>$db->table('ticket_scan_logs l')->select('t.serial_number,l.result,l.adult_qty,l.student_qty,l.operator_id,p.name,l.created_at')->join('tickets t','t.id=l.ticket_id','left')->join('event_access_points p','p.id=l.point_id')->where('l.event_id',$id)->orderBy('l.id'),
            'asignaciones'=>$db->table('ticket_assignments a')->select('t.serial_number,v.name,a.assigned_at,a.returned_at,a.actor_id,a.returned_by,t.status')->join('tickets t','t.id=a.ticket_id')->join('ticket_sellers v','v.id=a.seller_id')->where('t.event_id',$id)->orderBy('a.id'),
            'liquidaciones'=>$db->table('ticket_settlements l')->select('v.name,l.amount,l.reference,l.actor_id,l.created_at')->join('ticket_sellers v','v.id=l.seller_id')->where('v.event_id',$id)->orderBy('l.id'),
            default=>null,
        };
        if(!$q)return $this->response->setStatusCode(400)->setBody('Reporte inválido.');
        $out=fopen('php://temp','w+');fwrite($out,"\xEF\xBB\xBF");
        $headers=match($kind){'inventario'=>['Correlativo','Estado','Tipo','Precio USD'],'ventas'=>['Correlativo','Comprador','Importe original USD','Método','Fecha UTC','Reembolso USD','Responsable'],'asistencia'=>['Correlativo','Resultado','Adultos','Alumnos','Operador','Puesto','Fecha UTC'],'asignaciones'=>['Correlativo','Responsable','Asignado UTC','Devuelto UTC','Asignado por','Devuelto por','Estado'],'liquidaciones'=>['Responsable','Importe USD','Referencia','Operador','Fecha UTC']};
        fputcsv($out,$headers,',','"','');
        $query=$q->get();
        while($row=$query->getUnbufferedRow('array'))fputcsv($out,array_map(static fn($v)=>SupervisionPolicy::csv((string)($v??'')),array_values($row)),',','"','');
        $query->freeResult();rewind($out);$body=stream_get_contents($out);fclose($out);
        return $this->response->setContentType('text/csv','UTF-8')->setHeader('Content-Disposition','attachment; filename="ARS-'.$id.'-'.$kind.'.csv"')->setBody($body);
    }
}
