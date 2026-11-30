<?php
declare(strict_types=1);
namespace App\Controllers\App\Tickets;
use App\Controllers\BaseController;
use App\Services\Tickets\{CommerceService,TicketAvailability};
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;
use Throwable;
final class Commerce extends BaseController
{
    private function mutationResult(string $url,string $message,int $status):ResponseInterface
    {
        if($this->request->isAJAX())return $this->response->setStatusCode($status)->setHeader('Cache-Control','no-store, private')->setJSON(['ok'=>$status===200,'message'=>$message,'url'=>$url,'csrf'=>csrf_hash()]);
        return redirect()->to($url)->with($status===200?'message':'error',$message)->setHeader('Cache-Control','no-store, private');
    }
    private function guard():?ResponseInterface
    {
        $this->response->setHeader('Cache-Control','no-store, private')->setHeader('X-Robots-Tag','noindex, nofollow');
        if(!TicketAvailability::enabled())return $this->response->setStatusCode(404)->setBody('Página no disponible.');
        $u=auth()->user();
        if(!$u || !$u->inGroup('institutional_admin') || !$u->can('tickets.access') || !$u->can('tickets.assign') || !$u->can('tickets.sell') || !$u->can('tickets.report'))return $this->response->setStatusCode(403)->setBody('Acceso no autorizado.');
        return null;
    }
    private function input(string $key,int $max=200,bool $required=true):string
    {
        $v=$this->request->getPost($key)??'';
        if(!is_string($v) || mb_strlen(trim($v))>$max || ($required && trim($v)===''))throw new InvalidArgumentException('Completa correctamente el campo '.$key.'.');
        return trim($v);
    }
    private function number(string $key):int
    {
        $n=filter_var($this->input($key,10),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if($n===false)throw new InvalidArgumentException('Número inválido: '.$key);
        return $n;
    }
    public function index(int $id):ResponseInterface
    {
        if($denied=$this->guard())return $denied;
        $db=db_connect();$event=$db->table('events')->where('id',$id)->get()->getRowArray();
        if(!$event)return $this->response->setStatusCode(404)->setBody('Evento inexistente.');
        $sellers=(new CommerceService($db))->balances($id);
        $counts=$db->table('tickets')->select('status,COUNT(*) AS quantity')->where('event_id',$id)->groupBy('status')->get()->getResultArray();
        $totals=$db->table('ticket_sales s')->select('COUNT(*) AS quantity,SUM(s.amount) AS total')->join('tickets t','t.id=s.ticket_id')->where('t.event_id',$id)->get()->getRowArray();
        $sales=$db->table('ticket_sales s')->select('s.id,s.buyer_name,s.amount,s.method,s.reason,s.created_at,t.serial_number,v.name AS seller')->join('tickets t','t.id=s.ticket_id')->join('ticket_sellers v','v.id=s.seller_id','left')->where('t.event_id',$id)->orderBy('s.id','DESC')->limit(100)->get()->getResultArray();
        $settlements=$db->table('ticket_settlements l')->select('l.id,l.amount,l.reference,l.created_at,v.name')->join('ticket_sellers v','v.id=l.seller_id')->where('v.event_id',$id)->orderBy('l.id','DESC')->limit(100)->get()->getResultArray();
        $serial=$this->request->getGet('serial');$status=$this->request->getGet('status');
        $query=$db->table('tickets t')->select('t.serial_number,t.status,tt.name,tt.price,v.name AS seller')->join('ticket_types tt','tt.id=t.type_id')->join('ticket_assignments a','a.ticket_id=t.id AND a.returned_at IS NULL','left')->join('ticket_sellers v','v.id=a.seller_id','left')->where('t.event_id',$id);
        if(is_string($serial)&&ctype_digit($serial))$query->where('t.serial_number',(int)$serial);
        if(is_string($status)&&in_array($status,['CREATED','PRINTED','ASSIGNED','SOLD','REDEEMED','CANCELLED'],true))$query->where('t.status',$status);
        $rawSize=$this->request->getGet('per_page');
        $perPage=is_string($rawSize)&&in_array($rawSize,['10','25','50','100'],true)?(int)$rawSize:10;
        $totalRows=(clone $query)->countAllResults();
        $pages=max(1,(int)ceil($totalRows/$perPage));
        $rawPage=$this->request->getGet('page');
        $page=max(1,min($pages,is_string($rawPage)&&ctype_digit($rawPage)?(int)$rawPage:1));
        $rows=$query->orderBy('t.serial_number')->limit($perPage,($page-1)*$perPage)->get()->getResultArray();
        return $this->response->setBody(view('app/tickets/commerce',compact('event','sellers','counts','totals','sales','settlements','rows','serial','status','page','perPage','totalRows','pages')));
    }
    public function mutate(int $id):ResponseInterface
    {
        if($denied=$this->guard())return $denied;
        $url=site_url('tickets/eventos/'.$id.'/ventas');
        try{
            if($this->input('confirmed',3)!=='yes')throw new InvalidArgumentException('Confirma la operación.');
            $action=$this->input('action',16);$request=$this->input('request_id',32);
            $data=match($action){
                'seller'=>['name'=>$this->input('name',150),'contact'=>$this->input('contact',200,false)],
                'assign'=>['first'=>$this->number('first'),'last'=>$this->number('last'),'seller'=>$this->number('seller')],
                'return'=>['first'=>$this->number('first'),'last'=>$this->number('last')],
                'sale','courtesy'=>['first'=>$this->number('first'),'last'=>$this->number('last'),'buyer'=>$this->input('buyer',150),'contact'=>$this->input('contact',200,false),'method'=>$action==='sale'?$this->input('method',16):'COURTESY','reason'=>$action==='courtesy'?$this->input('reason'): ''],
                'settle'=>['seller'=>$this->number('seller'),'amount'=>$this->input('amount',13),'reference'=>$this->input('reference')],
                default=>throw new InvalidArgumentException('Operación inválida.'),
            };
            if($action==='sale' && !in_array($data['method'],['CASH','TRANSFER','OTHER'],true))throw new InvalidArgumentException('Forma de pago inválida.');
            if($action==='courtesy' && !auth()->user()->can('tickets.supervise'))throw new InvalidArgumentException('No tienes autorización para cortesías.');
            $message=(new CommerceService(db_connect()))->execute($id,(int)auth()->id(),$action,$data,$request);
            return $this->mutationResult($url,$message,200);
        }catch(InvalidArgumentException $e){return $this->mutationResult($url,$e->getMessage(),422);}
        catch(Throwable $e){log_message('error','ARS Tickets commerce failed: {class}',['class'=>$e::class]);return $this->mutationResult($url,'No se pudo registrar. Consulta los estados y el historial antes de reintentar.',503);}
    }
}
