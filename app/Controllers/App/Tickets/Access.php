<?php
declare(strict_types=1);
namespace App\Controllers\App\Tickets;
use App\Controllers\BaseController;
use App\Services\Tickets\{AccessService,TicketAvailability};
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;
use Throwable;
final class Access extends BaseController
{
    private function admin():bool{return auth()->user()->inGroup('institutional_admin') && auth()->user()->can('events.manage');}
    private function mutationResult(string $url,string $message,int $status):ResponseInterface
    {
        if($this->request->isAJAX())return $this->response->setStatusCode($status)->setHeader('Cache-Control','no-store, private')->setJSON(['ok'=>$status===200,'message'=>$message,'url'=>$url,'csrf'=>csrf_hash()]);
        return redirect()->to($url)->with($status===200?'message':'error',$message)->setHeader('Cache-Control','no-store, private');
    }
    private function guard(int $id):?ResponseInterface
    {
        $this->response->setHeader('Cache-Control','no-store, private, max-age=0')->setHeader('X-Robots-Tag','noindex,nofollow');
        if(!TicketAvailability::enabled())return $this->response->setStatusCode(404)->setBody('Página no disponible.');
        $u=auth()->user();
        if(!$u || !$u->can('tickets.access') || !$u->can('tickets.validate') || !(new AccessService(db_connect()))->authorized($id,(int)auth()->id(),$this->admin()))return $this->response->setStatusCode(403)->setBody('Acceso no autorizado.');
        return null;
    }
    private function input(string $key,int $max=200):string
    {
        $v=$this->request->getPost($key)??'';
        if(!is_string($v)||strlen($v)>$max)throw new InvalidArgumentException('Campo inválido.');
        return trim($v);
    }
    private function number(string $key,int $min=0,int $max=2147483647):int
    {
        $v=filter_var($this->input($key,10),FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>$max]]);
        if($v===false)throw new InvalidArgumentException('Cantidad o identificador inválido.');
        return $v;
    }
    public function index(int $id):ResponseInterface
    {
        if($denied=$this->guard($id))return $denied;
        $db=db_connect();$event=$db->table('events')->where('id',$id)->get()->getRowArray();
        if(!$event)return $this->response->setStatusCode(404)->setBody('Evento inexistente.');
        $admin=$this->admin();
        if (!$admin) return redirect()->to(site_url('tickets/eventos/'.$id.'/acceso/escaner'));
        $points=$db->table('event_access_points')->where('event_id',$id)->orderBy('name')->get()->getResultArray();
        $operators=[];$candidates=[];$logs=[];$totals=[];$entitlements=[];
        if($admin){
            $operators=$db->table('event_users eu')->select('eu.user_id,eu.revoked_at,u.username')->join('users u','u.id=eu.user_id')->where(['eu.event_id'=>$id,'eu.capability'=>'tickets.validate'])->get()->getResultArray();
            $candidates=$db->table('users u')->select('u.id,u.username')->join('auth_groups_users g','g.user_id=u.id')->where(['g.group'=>'ticket_operator','u.active'=>1,'u.deleted_at'=>null])->orderBy('u.username')->get()->getResultArray();
            $logs=$db->table('ticket_scan_logs l')->select('l.id,l.operation,l.result,l.adult_qty,l.student_qty,l.created_at,t.serial_number,u.username,p.name AS point')->join('tickets t','t.id=l.ticket_id','left')->join('users u','u.id=l.operator_id')->join('event_access_points p','p.id=l.point_id')->where('l.event_id',$id)->orderBy('l.id','DESC')->limit(100)->get()->getResultArray();
            $totals=$db->table('ticket_scan_logs')->select('SUM(adult_qty) AS adults,SUM(student_qty) AS students',false)->where(['event_id'=>$id,'result'=>'ADMITTED'])->get()->getRowArray();
            $entitlements=$db->table('tickets t')->select('SUM(tt.adult_qty) AS adults,SUM(tt.student_qty) AS students,COUNT(*) AS cards',false)->join('ticket_types tt','tt.id=t.type_id')->join('ticket_sales s','s.ticket_id=t.id')->where('t.event_id',$id)->whereIn('t.status',['SOLD','REDEEMED'])->get()->getRowArray();
        }
        if($this->request->isAJAX() && $this->request->getGet('partial')==='attendance'){
            $url=site_url('tickets/eventos/'.$id.'/acceso');
            return $this->response->setJSON([
                'metrics'=>view('app/tickets/components/attendance_metrics',compact('url','totals','entitlements')),
                'history'=>view('app/tickets/components/attendance_history',compact('logs')),
            ]);
        }
        return $this->response->setBody(view('app/tickets/access',compact('event','admin','points','operators','candidates','logs','totals','entitlements')));
    }
    public function scanner(int $id):ResponseInterface
    {
        if($denied=$this->guard($id))return $denied;
        $db=db_connect();
        $event=$db->table('events')->where('id',$id)->get()->getRowArray();
        if(!$event)return $this->response->setStatusCode(404)->setBody('Evento inexistente.');
        $active=$db->table('event_access_points')->where(['event_id'=>$id,'active'=>1])->orderBy('name')->get()->getResultArray();
        $admin=$this->admin();
        try{$qa=\App\Services\Tickets\TicketClock::simulated($db,$id);}
        catch(InvalidArgumentException $e){return $this->response->setStatusCode(422)->setBody(esc($e->getMessage()));}
        return $this->response->setBody(view('app/tickets/scanner',compact('event','active','admin','qa')));
    }
    public function manifest(int $id):ResponseInterface
    {
        if($denied=$this->guard($id))return $denied;
        $start=site_url('tickets/eventos/'.$id.'/acceso/escaner');
        return $this->response->setJSON(['id'=>$start,'name'=>'ARS Access','short_name'=>'ARS Access','lang'=>'es','start_url'=>$start,'scope'=>site_url('tickets/eventos/'.$id.'/acceso/'),'display'=>'standalone','background_color'=>'#f8fafc','theme_color'=>'#071b49','icons'=>[
            ['src'=>base_url('assets/img/tickets/ars-access-192.svg'),'sizes'=>'192x192','type'=>'image/svg+xml','purpose'=>'any'],
            ['src'=>base_url('assets/img/tickets/ars-access-512.svg'),'sizes'=>'512x512','type'=>'image/svg+xml','purpose'=>'any']
        ]])->setContentType('application/manifest+json');
    }
    public function worker(int $id):ResponseInterface
    {
        if($denied=$this->guard($id))return $denied;
        // Network-only worker: never store authentication, QR data or admissions.
        return $this->response->setContentType('application/javascript')->setBody("self.addEventListener('install',()=>self.skipWaiting());\nself.addEventListener('activate',e=>e.waitUntil(self.clients.claim()));\nself.addEventListener('fetch',()=>{});\n");
    }
    public function configure(int $id):ResponseInterface
    {
        if($denied=$this->guard($id))return $denied;
        if(!$this->admin())return $this->response->setStatusCode(403)->setBody('Acceso no autorizado.');
        $url=site_url('tickets/eventos/'.$id.'/acceso');
        try{
            $action=$this->input('action',20);
            (new AccessService(db_connect()))->configure($id,(int)auth()->id(),$action,$action==='point'?0:$this->number('target',1),$this->input('name',100));
            return $this->mutationResult($url,'Configuración guardada.',200);
        }catch(InvalidArgumentException $e){return $this->mutationResult($url,$e->getMessage(),422);}
        catch(Throwable $e){log_message('error','ARS access configuration failed: {class}',['class'=>$e::class]);return $this->mutationResult($url,'No se pudo guardar la configuración.',503);}
    }
    public function process(int $id):ResponseInterface
    {
        if($denied=$this->guard($id))return $denied;
        try{
            $result=(new AccessService(db_connect()))->process($id,(int)auth()->id(),$this->admin(),$this->number('point',1),$this->input('operation',12),$this->input('code'),$this->number('adults',0,100),$this->number('students',0,100),$this->input('request_id',32));
            return $this->response->setJSON($result+['csrf'=>csrf_hash()]);
        }catch(InvalidArgumentException $e){return $this->response->setStatusCode(422)->setJSON(['result'=>'ERROR','message'=>$e->getMessage(),'csrf'=>csrf_hash()]);}
        catch(Throwable $e){log_message('error','ARS access failed: {class}',['class'=>$e::class]);return $this->response->setStatusCode(503)->setJSON(['result'=>'ERROR','message'=>'No se pudo confirmar la operación. No autorices el ingreso; reintenta la misma solicitud.','csrf'=>csrf_hash()]);}
    }
}
