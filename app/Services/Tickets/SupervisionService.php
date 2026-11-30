<?php
declare(strict_types=1);
namespace App\Services\Tickets;
use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;
use RuntimeException;
use Throwable;
final class SupervisionService
{
    public function __construct(private BaseConnection $db){}
    private function insert(string $table,array $data):int
    {
        if(!$this->db->table($table)->insert($data))throw new RuntimeException('No se pudo guardar.');
        return (int)$this->db->insertID();
    }
    private function audit(int $actor,string $action,string $subject,int $id,string $now):void
    {
        $this->insert('audit_logs',['actor_user_id'=>$actor,'action'=>'tickets.supervision.'.$action,'subject_type'=>$subject,'subject_id'=>(string)$id,'metadata_json'=>'{}','created_at'=>$now]);
    }
    public function summary(int $id):array
    {
        $counts=[];foreach($this->db->table('tickets')->select('status,COUNT(*) AS n')->where('event_id',$id)->groupBy('status')->get()->getResultArray() as $r)$counts[$r['status']]=(int)$r['n'];
        $sales=$this->db->table('ticket_sales s')->select('COUNT(*) AS n,SUM(s.amount) AS total,SUM(CASE WHEN s.method = \'COURTESY\' THEN 1 ELSE 0 END) AS courtesy',false)->join('tickets t','t.id=s.ticket_id')->join('ticket_cancellations c','c.ticket_id=t.id','left')->where('t.event_id',$id)->where('c.id',null)->get()->getRowArray();
        $refund=$this->db->table('ticket_cancellations')->selectSum('refund_amount','total')->where('event_id',$id)->get()->getRowArray();
        $admit=$this->db->table('ticket_scan_logs')->select('SUM(adult_qty) AS adults,SUM(student_qty) AS students',false)->where(['event_id'=>$id,'result'=>'ADMITTED'])->get()->getRowArray();
        $benefits=$this->db->table('tickets t')->select('SUM(tt.adult_qty) AS adults,SUM(tt.student_qty) AS students',false)->join('ticket_types tt','tt.id=t.type_id')->where('t.event_id',$id)->whereIn('t.status',['SOLD','REDEEMED'])->get()->getRowArray();
        $sellers=(new CommerceService($this->db))->balances($id);
        $inconsistent=$this->db->table('tickets t')->join('ticket_sales s','s.ticket_id=t.id','left')->join('ticket_cancellations c','c.ticket_id=t.id','left')->where('t.event_id',$id)->groupStart()->groupStart()->whereIn('t.status',['SOLD','REDEEMED'])->groupStart()->where('s.id',null)->orWhere('c.id IS NOT NULL',null,false)->groupEnd()->groupEnd()->orGroupStart()->whereNotIn('t.status',['SOLD','REDEEMED','CANCELLED'])->where('s.id IS NOT NULL',null,false)->groupEnd()->orGroupStart()->where('t.status','CANCELLED')->where('c.id',null)->groupEnd()->groupEnd()->countAllResults();
        return ['counts'=>$counts,'issued'=>array_sum($counts),'assigned'=>$counts['ASSIGNED']??0,'sales'=>(int)($sales['n']??0),'courtesy'=>(int)($sales['courtesy']??0),'net'=>(string)($sales['total']??'0.00'),'refund'=>(string)($refund['total']??'0.00'),'due'=>array_sum(array_column($sellers,'due')),'settled'=>array_sum(array_column($sellers,'paid')),'adults'=>(int)($admit['adults']??0),'students'=>(int)($admit['students']??0),'adult_max'=>(int)($benefits['adults']??0),'student_max'=>(int)($benefits['students']??0),'incidents'=>$this->db->table('ticket_incidents')->where(['event_id'=>$id,'status'=>'OPEN'])->countAllResults(),'inconsistent'=>$inconsistent,'sellers'=>$sellers];
    }
    public function execute(int $id,int $actor,string $action,int $target,string $note,string $reference):void
    {
        if(trim($note)===''||mb_strlen($note)>500||mb_strlen($reference)>500)throw new InvalidArgumentException('Indica una justificación de hasta 500 caracteres.');
        if(!$this->db->transBegin())throw new RuntimeException('No se pudo iniciar.');
        try{
            $table=$this->db->protectIdentifiers($this->db->prefixTable('events'));
            $e=$this->db->query("SELECT * FROM {$table} WHERE id=? FOR UPDATE",[$id])->getRowArray();
            if(!$e)throw new InvalidArgumentException('Evento inexistente.');
            $now=gmdate('Y-m-d H:i:s');
            if($action==='incident'){
                $t=$target?$this->db->table('tickets')->where(['event_id'=>$id,'serial_number'=>$target])->get()->getRowArray():null;
                if($target&&!$t)throw new InvalidArgumentException('Correlativo inexistente.');
                $n=$this->insert('ticket_incidents',['event_id'=>$id,'ticket_id'=>$t?$t['id']:null,'actor_id'=>$actor,'description'=>$note,'created_at'=>$now]);
                $this->audit($actor,$action,'ticket_incident',$n,$now);
            }elseif($action==='resolve'){
                if(!$this->db->table('ticket_incidents')->where(['id'=>$target,'event_id'=>$id,'status'=>'OPEN'])->update(['status'=>'RESOLVED','resolution'=>$note,'resolved_by'=>$actor,'resolved_at'=>$now])||$this->db->affectedRows()!==1)throw new InvalidArgumentException('Incidencia no disponible.');
                $this->audit($actor,$action,'ticket_incident',$target,$now);
            }elseif($action==='cancel'){
                if($e['status']!=='OPEN')throw new InvalidArgumentException('Solo se anulan tarjetas de eventos abiertos.');
                $t=$this->db->table('tickets')->where(['event_id'=>$id,'serial_number'=>$target])->get()->getRowArray();
                if(!$t)throw new InvalidArgumentException('Tarjeta inexistente.');
                $tid=(int)$t['id'];
                $used=$this->db->table('ticket_scan_logs')->where(['ticket_id'=>$tid,'result'=>'ADMITTED'])->countAllResults();
                $sale=$this->db->table('ticket_sales')->where('ticket_id',$tid)->get()->getRowArray();
                if(($t['status']==='SOLD')!==!!$sale)throw new InvalidArgumentException('Estado y venta inconsistentes.');
                $amount=CommercePolicy::cents((string)($sale['amount']??'0'));
                // Do not reverse money already delivered; no partial refunds in this cut.
                $due=$amount;
                if($sale && $sale['seller_id']!==null){
                    $due=0;foreach((new CommerceService($this->db))->balances($id) as $s)if((int)$s['id']===(int)$sale['seller_id'])$due=$s['due'];
                }
                SupervisionPolicy::cancellation($t['status'],$used,$amount,$due,$reference);
                if(!$this->db->table('tickets')->where(['id'=>$tid,'status'=>$t['status']])->update(['status'=>'CANCELLED'])||$this->db->affectedRows()!==1)throw new RuntimeException('Estado modificado.');
                if($t['status']==='ASSIGNED'){
                    if(!$this->db->table('ticket_assignments')->where(['ticket_id'=>$tid,'returned_at'=>null])->update(['returned_at'=>$now,'returned_by'=>$actor])||$this->db->affectedRows()!==1)throw new RuntimeException('Asignación inconsistente.');
                }
                $n=$this->insert('ticket_cancellations',['event_id'=>$id,'ticket_id'=>$tid,'actor_id'=>$actor,'reason'=>$note,'refund_amount'=>CommercePolicy::money($amount),'refund_reference'=>$reference?:null,'created_at'=>$now]);
                $this->insert('ticket_status_history',['ticket_id'=>$tid,'actor_id'=>$actor,'from_status'=>$t['status'],'to_status'=>'CANCELLED','reason'=>'CANCELLED_BY_SUPERVISOR','created_at'=>$now]);
                $this->audit($actor,$action,'ticket_cancellation',$n,$now);
            }elseif($action==='close'){
                if($e['status']!=='OPEN')throw new InvalidArgumentException('El evento no está abierto.');
                $qa=TicketClock::simulated($this->db,$id);
                $s=$this->summary($id);$b=SupervisionPolicy::blockers($s,$qa??$now,$e['access_to']);
                if($b)throw new InvalidArgumentException(implode(' ',$b));
                if($qa!==null) $s+=['qa_mode'=>true,'simulated_utc'=>$qa,'real_utc'=>$now];
                // The reference confirms physical/financial reconciliation, including direct sales.
                $n=$this->insert('ticket_event_closures',['event_id'=>$id,'actor_id'=>$actor,'snapshot_json'=>json_encode($s,JSON_THROW_ON_ERROR),'reference'=>$note,'created_at'=>$now]);
                if(!$this->db->table('events')->where(['id'=>$id,'status'=>'OPEN'])->update(['status'=>'CLOSED','updated_at'=>$now])||$this->db->affectedRows()!==1)throw new RuntimeException('Estado modificado.');
                if($qa===null)$this->audit($actor,$action,'ticket_event_closure',$n,$now);
                else $this->insert('audit_logs',['actor_user_id'=>$actor,'action'=>'tickets.supervision.qa.close','subject_type'=>'ticket_event_closure','subject_id'=>(string)$n,'metadata_json'=>json_encode(['qa_mode'=>true,'simulated_utc'=>$qa],JSON_THROW_ON_ERROR),'created_at'=>$now]);
            }else throw new InvalidArgumentException('Operación inválida.');
            if(!$this->db->transStatus()||!$this->db->transCommit())throw new RuntimeException('No se pudo confirmar.');
        }catch(Throwable $ex){$this->db->transRollback();throw $ex;}
    }
}
