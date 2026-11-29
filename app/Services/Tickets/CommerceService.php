<?php
declare(strict_types=1);
namespace App\Services\Tickets;
use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;
use RuntimeException;
use Throwable;
final class CommerceService
{
    public function __construct(private BaseConnection $db){}
    private function insert(string $table,array $data):int
    {
        if(!$this->db->table($table)->insert($data))throw new RuntimeException('No se pudo registrar la operación.');
        return (int)$this->db->insertID();
    }
    private function audit(int $actor,string $action,string $type,int $id,string $now):void
    {
        $this->insert('audit_logs',['actor_user_id'=>$actor,'action'=>'tickets.commerce.'.$action,'subject_type'=>$type,'subject_id'=>(string)$id,'metadata_json'=>'{}','created_at'=>$now]);
    }
    private function seller(int $event,int $id):array
    {
        $row=$this->db->table('ticket_sellers')->where(['event_id'=>$event,'id'=>$id])->get()->getRowArray();
        if(!$row)throw new InvalidArgumentException('Responsable inexistente en el evento.');
        return $row;
    }
    public function balances(int $event):array
    {
        $rows=$this->db->table('ticket_sellers')->where('event_id',$event)->orderBy('name')->get()->getResultArray();
        foreach($rows as &$row){
            $id=$row['id'];
            $sales=$this->db->table('ticket_sales s')->selectSum('s.amount','total')->join('ticket_cancellations c','c.ticket_id=s.ticket_id','left')->where('s.seller_id',$id)->where('c.id',null)->get()->getRowArray();
            $paid=$this->db->table('ticket_settlements')->selectSum('amount','total')->where('seller_id',$id)->get()->getRowArray();
            $row['sales']=CommercePolicy::cents((string)($sales['total']??'0'));
            $row['paid']=CommercePolicy::cents((string)($paid['total']??'0'));
            $row['due']=$row['sales']-$row['paid'];
            $row['stock']=$this->db->table('ticket_assignments a')->join('tickets t','t.id=a.ticket_id')->where(['a.seller_id'=>$id,'a.returned_at'=>null,'t.status'=>'ASSIGNED','t.event_id'=>$event])->countAllResults();
        }unset($row);
        return $rows;
    }
    public function execute(int $eventId,int $actor,string $action,array $data,string $request):string
    {
        if(!preg_match('/^[a-f0-9]{32}$/D',$request))throw new InvalidArgumentException('Solicitud inválida; recarga la pantalla.');
        $hash=hash('sha256',json_encode([$action,$data],JSON_THROW_ON_ERROR));
        if(!$this->db->transBegin())throw new RuntimeException('No se pudo iniciar la operación.');
        try{
            $table=$this->db->protectIdentifiers($this->db->prefixTable('events'));
            $event=$this->db->query("SELECT * FROM {$table} WHERE id=? FOR UPDATE",[$eventId])->getRowArray();
            if(!$event)throw new InvalidArgumentException('Evento inexistente.');
            $prior=$this->db->table('ticket_commerce_requests')->where(['event_id'=>$eventId,'actor_id'=>$actor,'request_id'=>$request])->get()->getRowArray();
            if($prior){
                if(!hash_equals($prior['payload_hash'],$hash))throw new InvalidArgumentException('Solicitud repetida con datos distintos.');
                $message='Operación ya registrada; no se duplicó.';
            }else{
                $now=gmdate('Y-m-d H:i:s');
                if($action!=='settle' && $event['status']!=='OPEN')throw new InvalidArgumentException('El evento debe estar abierto.');
                if($action==='settle' && !in_array($event['status'],['OPEN','CANCELLED'],true))throw new InvalidArgumentException('Evento no disponible para liquidación.');
                if($action==='seller'){
                    if($this->db->table('ticket_sellers')->where(['event_id'=>$eventId,'name'=>$data['name']])->countAllResults())throw new InvalidArgumentException('Ya existe un responsable con ese nombre.');
                    $id=$this->insert('ticket_sellers',['event_id'=>$eventId,'name'=>$data['name'],'contact'=>$data['contact']?:null,'actor_id'=>$actor,'created_at'=>$now]);
                    $this->audit($actor,$action,'ticket_seller',$id,$now);$message='Responsable registrado.';
                }elseif($action==='settle'){
                    $this->seller($eventId,$data['seller']);$due=0;
                    foreach($this->balances($eventId) as $s)if((int)$s['id']===$data['seller'])$due=$s['due'];
                    $cents=CommercePolicy::cents($data['amount']);CommercePolicy::settlement($cents,$due);
                    $id=$this->insert('ticket_settlements',['seller_id'=>$data['seller'],'amount'=>CommercePolicy::money($cents),'reference'=>$data['reference'],'actor_id'=>$actor,'created_at'=>$now]);
                    $this->audit($actor,$action,'ticket_settlement',$id,$now);$message='Entrega de dinero registrada.';
                }else{
                    if(!in_array($action,['assign','return','sale','courtesy'],true))throw new InvalidArgumentException('Operación inválida.');
                    CommercePolicy::range($data['first'],$data['last']);
                    if($action==='assign')$this->seller($eventId,$data['seller']);
                    $rows=$this->db->table('tickets t')->select('t.id,t.serial_number,t.status,tt.price')->join('ticket_types tt','tt.id=t.type_id AND tt.event_id=t.event_id')->where('t.event_id',$eventId)->where('t.serial_number >=',$data['first'])->where('t.serial_number <=',$data['last'])->orderBy('t.serial_number')->get()->getResultArray();
                    if(count($rows)!==$data['last']-$data['first']+1)throw new InvalidArgumentException('El rango contiene correlativos inexistentes.');
                    foreach($rows as $row){
                        $id=(int)$row['id'];$next=CommercePolicy::next($action,$row['status']);
                        $active=$this->db->table('ticket_assignments')->where(['ticket_id'=>$id,'returned_at'=>null])->get()->getResultArray();
                        if(count($active)>1 || ($row['status']==='ASSIGNED')!== (count($active)===1))throw new RuntimeException('Asignación inconsistente.');
                        $seller=$active?(int)$active[0]['seller_id']:null;
                        if($seller!==null)$this->seller($eventId,$seller);
                        if($action==='assign'){
                            $this->insert('ticket_assignments',['ticket_id'=>$id,'seller_id'=>$data['seller'],'actor_id'=>$actor,'assigned_at'=>$now]);
                        }elseif($action==='return'){
                            if(!$this->db->table('ticket_assignments')->where(['id'=>$active[0]['id'],'returned_at'=>null])->update(['returned_at'=>$now,'returned_by'=>$actor]) || $this->db->affectedRows()!==1)throw new RuntimeException('No se pudo devolver.');
                        }else{
                            $this->insert('ticket_sales',['ticket_id'=>$id,'seller_id'=>$seller,'buyer_name'=>$data['buyer'],'buyer_contact'=>$data['contact']?:null,'amount'=>$action==='courtesy'?'0.00':$row['price'],'method'=>$action==='courtesy'?'COURTESY':$data['method'],'reason'=>$action==='courtesy'?$data['reason']:null,'actor_id'=>$actor,'created_at'=>$now]);
                        }
                        if(!$this->db->table('tickets')->where(['id'=>$id,'status'=>$row['status']])->update(['status'=>$next]) || $this->db->affectedRows()!==1)throw new RuntimeException('Estado modificado.');
                        $this->insert('ticket_status_history',['ticket_id'=>$id,'actor_id'=>$actor,'from_status'=>$row['status'],'to_status'=>$next,'reason'=>strtoupper($action),'created_at'=>$now]);
                        $this->audit($actor,$action,'ticket',$id,$now);
                    }
                    $message='Operación registrada: '.count($rows).' tarjeta(s).';
                }
                $this->insert('ticket_commerce_requests',['event_id'=>$eventId,'actor_id'=>$actor,'request_id'=>$request,'payload_hash'=>$hash,'created_at'=>$now]);
            }
            if(!$this->db->transStatus() || !$this->db->transCommit())throw new RuntimeException('No se pudo confirmar.');
            return $message;
        }catch(Throwable $e){$this->db->transRollback();throw $e;}
    }
}
