<?php
declare(strict_types=1);
namespace App\Services\Tickets;
use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;
use RuntimeException;
use Throwable;
final class AccessService
{
    public function __construct(private BaseConnection $db){}
    private function insert(string $table,array $row):int
    {
        if(!$this->db->table($table)->insert($row))throw new RuntimeException('No se pudo registrar.');
        return (int)$this->db->insertID();
    }
    private function transaction(int $id,callable $work):mixed
    {
        if(!$this->db->transBegin())throw new RuntimeException('No se pudo iniciar.');
        try{
            $table=$this->db->protectIdentifiers($this->db->prefixTable('events'));
            $event=$this->db->query("SELECT * FROM {$table} WHERE id=? FOR UPDATE",[$id])->getRowArray();
            if(!$event)throw new InvalidArgumentException('Evento inexistente.');
            $result=$work($event);
            if(!$this->db->transStatus() || !$this->db->transCommit())throw new RuntimeException('No se pudo confirmar.');
            return $result;
        }catch(Throwable $e){$this->db->transRollback();throw $e;}
    }
    public function authorized(int $event,int $user,bool $admin):bool
    {
        return $admin || $this->db->table('event_users')->where(['event_id'=>$event,'user_id'=>$user,'capability'=>'tickets.validate','revoked_at'=>null])->countAllResults()===1;
    }
    private function audit(int $actor,string $action,string $subject,int $id,string $now):void
    {
        $this->insert('audit_logs',['actor_user_id'=>$actor,'action'=>'tickets.access.'.$action,'subject_type'=>$subject,'subject_id'=>(string)$id,'metadata_json'=>'{}','created_at'=>$now]);
    }
    public function configure(int $event,int $actor,string $action,int $target,string $name):void
    {
        $this->transaction($event,function($e)use($event,$actor,$action,$target,$name){
            $now=gmdate('Y-m-d H:i:s');
            if($action==='point'){
                if($name==='' || mb_strlen($name)>100)throw new InvalidArgumentException('Nombre de punto inválido.');
                if($this->db->table('event_access_points')->where(['event_id'=>$event,'name'=>$name])->countAllResults())throw new InvalidArgumentException('El punto ya existe.');
                $id=$this->insert('event_access_points',['event_id'=>$event,'name'=>$name,'active'=>1]);
                $this->audit($actor,'point','event_access_point',$id,$now);
            }elseif(in_array($action,['enable_point','disable_point'],true)){
                $row=$this->db->table('event_access_points')->where(['event_id'=>$event,'id'=>$target])->get()->getRowArray();
                if(!$row)throw new InvalidArgumentException('Punto inexistente.');
                if(!$this->db->table('event_access_points')->where('id',$target)->update(['active'=>$action==='enable_point'?1:0]))throw new RuntimeException('No se pudo actualizar.');
                $this->audit($actor,$action,'event_access_point',$target,$now);
            }elseif(in_array($action,['grant','revoke'],true)){
                if($action==='grant'){
                    $user=auth()->getProvider()->findById($target);
                    if(!$user || !$user->active || !$user->inGroup('ticket_operator') || !$user->can('tickets.access') || !$user->can('tickets.validate'))throw new InvalidArgumentException('Selecciona una cuenta activa del grupo Operador de eventos.');
                }
                $where=['event_id'=>$event,'user_id'=>$target,'capability'=>'tickets.validate'];
                $existing=$this->db->table('event_users')->where($where)->get()->getRowArray();
                if($existing){
                    if(!$this->db->table('event_users')->where('id',$existing['id'])->update(['revoked_at'=>$action==='grant'?null:$now]))throw new RuntimeException('No se pudo actualizar.');
                    $id=(int)$existing['id'];
                }elseif($action==='grant')$id=$this->insert('event_users',$where+['revoked_at'=>null]);
                else throw new InvalidArgumentException('Asignación inexistente.');
                $this->audit($actor,$action,'event_user',$id,$now);
            }else throw new InvalidArgumentException('Operación inválida.');
        });
    }
    public function process(int $event,int $actor,bool $admin,int $point,string $operation,string $code,int $a,int $s,string $request):array
    {
        if(!in_array($operation,['verify','confirm'],true) || !preg_match('/^[a-f0-9]{32}$/D',$request) || strlen($code)>200 || min($a,$s)<0 || max($a,$s)>100)throw new InvalidArgumentException('Solicitud inválida.');
        $simulated=TicketClock::simulated($this->db,$event);
        $credential=AccessPolicy::credential($code);
        $payload=hash('sha256',json_encode($simulated===null?[$operation,$credential,$a,$s,$point]:[$operation,$credential,$a,$s,$point,'QA',$simulated],JSON_THROW_ON_ERROR));
        return $this->transaction($event,function($e)use($event,$actor,$admin,$point,$operation,$credential,$a,$s,$request,$payload,$simulated){
            if(!$this->authorized($event,$actor,$admin))throw new InvalidArgumentException('No tienes autorización para este evento.');
            $p=$this->db->table('event_access_points')->where(['event_id'=>$event,'id'=>$point,'active'=>1])->get()->getRowArray();
            if(!$p)throw new InvalidArgumentException('Punto de acceso no disponible.');
            $previous=$this->db->table('ticket_scan_logs')->where(['event_id'=>$event,'operator_id'=>$actor,'request_id'=>$request])->get()->getRowArray();
            if($previous){
                if(!hash_equals($previous['payload_hash'],$payload))throw new InvalidArgumentException('Solicitud repetida con datos distintos.');
                return json_decode($previous['response_json'],true,512,JSON_THROW_ON_ERROR)+['replayed'=>true];
            }
            $now=gmdate('Y-m-d H:i:s');$ticket=null;$result='INVALID_CODE';$message='Código no reconocido.';$info=[];$admittedA=$admittedS=0;
            if($credential){
                $ticket=$this->db->table('tickets t')->select('t.id,t.serial_number,t.status,tt.name,tt.adult_qty,tt.student_qty,s.id AS sale_id')->join('ticket_types tt','tt.id=t.type_id AND tt.event_id=t.event_id')->join('ticket_sales s','s.ticket_id=t.id','left')->where('t.event_id',$event)->where('t.'.$credential[0],$credential[1])->get()->getRowArray();
                if(!$ticket){$result='NOT_FOUND';$message='La tarjeta no pertenece a este evento o no existe.';}
                else{
                    $used=$this->db->table('ticket_scan_logs')->select('SUM(adult_qty) AS a,SUM(student_qty) AS s',false)->where(['ticket_id'=>$ticket['id'],'result'=>'ADMITTED'])->get()->getRowArray();
                    [$ra,$rs]=AccessPolicy::remaining((int)$ticket['adult_qty'],(int)$ticket['student_qty'],(int)($used['a']??0),(int)($used['s']??0));
                    $info=['serial'=>str_pad((string)$ticket['serial_number'],6,'0',STR_PAD_LEFT),'type'=>$ticket['name'],'status'=>$ticket['status'],'adults'=>$ra,'students'=>$rs];
                    if($ticket['status']==='REDEEMED'){$result='USED';$message='Entrada completamente utilizada.';}
                    elseif($ticket['status']!=='SOLD' || !$ticket['sale_id']){$result='INACTIVE';$message='Tarjeta no activada o anulada.';}
                    elseif(!AccessPolicy::window($e,$simulated??$now)){$result='OUTSIDE_WINDOW';$message='El acceso está fuera del horario autorizado o el evento no está abierto.';}
                    elseif($ra+$rs===0){$result='USED';$message='No quedan beneficios disponibles.';}
                    elseif($operation==='verify'){$result='VALID';$message='Tarjeta válida. Selecciona personas y confirma el ingreso.';}
                    else{
                        try{$full=AccessPolicy::consume($a,$s,$ra,$rs);}
                        catch(InvalidArgumentException $ex){$full=null;$result='INVALID_QUANTITY';$message=$ex->getMessage();}
                        if($full!==null){
                            $admittedA=$a;$admittedS=$s;$result='ADMITTED';$message='Ingreso registrado.';
                            $info['adults']=$ra-$a;$info['students']=$rs-$s;
                            if($full){
                                if(!$this->db->table('tickets')->where(['id'=>$ticket['id'],'status'=>'SOLD'])->update(['status'=>'REDEEMED']) || $this->db->affectedRows()!==1)throw new RuntimeException('Estado modificado.');
                                $this->insert('ticket_status_history',['ticket_id'=>$ticket['id'],'actor_id'=>$actor,'from_status'=>'SOLD','to_status'=>'REDEEMED','reason'=>$simulated===null?'ACCESS_COMPLETE':'ACCESS_QA_COMPLETE','created_at'=>$now]);
                                $info['status']='REDEEMED';
                            }
                        }
                    }
                }
            }
            $response=['result'=>$result,'message'=>$message,'ticket'=>$info,'admitted_adults'=>$admittedA,'admitted_students'=>$admittedS];
            if($simulated!==null) $response+=['qa_mode'=>true,'qa_datetime_utc'=>$simulated];
            $log=$this->insert('ticket_scan_logs',['event_id'=>$event,'ticket_id'=>$ticket?(int)$ticket['id']:null,'operator_id'=>$actor,'point_id'=>$point,'request_id'=>$request,'operation'=>$operation,'result'=>$result,'adult_qty'=>$admittedA,'student_qty'=>$admittedS,'payload_hash'=>$payload,'response_json'=>json_encode($response,JSON_THROW_ON_ERROR),'created_at'=>$now]);
            if($simulated!==null){
                $this->insert('audit_logs',['actor_user_id'=>$actor,'action'=>'tickets.access.qa.'.$operation,'subject_type'=>'ticket_scan_log','subject_id'=>(string)$log,'metadata_json'=>json_encode(['qa_mode'=>true,'simulated_utc'=>$simulated,'result'=>$result],JSON_THROW_ON_ERROR),'created_at'=>$now]);
            }elseif($result==='ADMITTED')$this->audit($actor,'admit','ticket_scan_log',$log,$now);
            return $response;
        });
    }
}
