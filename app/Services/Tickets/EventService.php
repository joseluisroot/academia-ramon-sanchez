<?php
declare(strict_types=1);
namespace App\Services\Tickets;

use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class EventService
{
    public function __construct(private BaseConnection $db) {}

    private function transaction(callable $work): mixed
    {
        $this->db->transBegin();
        try {
            $result = $work();
            if (!$this->db->transStatus() || !$this->db->transCommit()) {
                throw new RuntimeException('No se pudo guardar.');
            }
            return $result;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function locked(int $id): array
    {
        $table = $this->db->protectIdentifiers($this->db->prefixTable('events'));
        $row = $this->db->query("SELECT * FROM {$table} WHERE id = ? FOR UPDATE", [$id])->getRowArray();
        if (!$row) throw new InvalidArgumentException('Evento inexistente.');
        return $row;
    }

    private function audit(int $actor, int $id, string $action): void
    {
        if (!$this->db->table('audit_logs')->insert([
            'actor_user_id'=>$actor,'action'=>$action,'subject_type'=>'ticket_event',
            'subject_id'=>(string)$id,'metadata_json'=>'{}','created_at'=>gmdate('Y-m-d H:i:s'),
        ])) throw new RuntimeException('No se pudo auditar.');
    }

    private function allocated(int $id): int
    {
        $row=$this->db->table('ticket_types')->select('SUM(quota * (adult_qty + student_qty)) AS seats',false)->where('event_id',$id)->get()->getRowArray();
        return (int)($row['seats'] ?? 0);
    }

    public function save(?int $id, array $data, int $actor): int
    {
        return $this->transaction(function () use ($id,$data,$actor) {
            $data['updated_at']=gmdate('Y-m-d H:i:s');
            if ($id===null) {
                $data['status']='DRAFT';
                $data['created_at']=$data['updated_at'];
                if (!$this->db->table('events')->insert($data)) throw new RuntimeException('No se pudo crear.');
                $id=(int)$this->db->insertID();
            } else {
                $event=$this->locked($id);
                if ($event['status']!=='DRAFT' || $this->allocated($id)>$data['capacity']) throw new InvalidArgumentException('Solo se editan borradores y la capacidad debe cubrir las cuotas.');
                foreach($this->db->table('ticket_types')->where('event_id',$id)->get()->getResultArray() as $type) Templates\TemplateRegistry::load(array_replace($event,$data),$type);
                if (!$this->db->table('events')->where('id',$id)->update($data)) throw new RuntimeException('No se pudo actualizar.');
            }
            $this->audit($actor,$id,'tickets.event.save');
            return $id;
        });
    }

    public function addType(int $id,array $data,int $actor): void
    {
        $this->transaction(function () use ($id,$data,$actor) {
            $event=$this->locked($id);
            $seats=EventPolicy::seats($data['quota'],$data['adult_qty'],$data['student_qty']);
            if ($event['status']!=='DRAFT') throw new InvalidArgumentException('Solo se agregan tipos en eventos en borrador.');
            $available=(int)$event['capacity']-$this->allocated($id);
            if($seats>$available) throw new InvalidArgumentException("Capacidad insuficiente: necesitas {$seats} espacios y tienes {$available} disponibles.");
            Templates\TemplateRegistry::load($event,$data);
            $data['event_id']=$id;
            if (!$this->db->table('ticket_types')->insert($data)) throw new RuntimeException('No se pudo crear el tipo.');
            $this->audit($actor,$id,'tickets.type.create');
        });
    }

    public function updateType(int $id, int $typeId, array $data, int $actor): void
    {
        $this->transaction(function () use ($id,$typeId,$data,$actor) {
            $event=$this->locked($id);
            $type=$this->db->table('ticket_types')->where('event_id',$id)->where('id',$typeId)->get()->getRowArray();
            if ($event['status']!=='DRAFT' || !$type) throw new InvalidArgumentException('Tipo inexistente o evento no editable.');
            Templates\TemplateRegistry::load($event,$data);
            $old=EventPolicy::seats((int)$type['quota'],(int)$type['adult_qty'],(int)$type['student_qty']);
            $new=EventPolicy::seats($data['quota'],$data['adult_qty'],$data['student_qty']);
            $available=(int)$event['capacity']-$this->allocated($id)+$old;
            if($new>$available) throw new InvalidArgumentException("Capacidad insuficiente: necesitas {$new} espacios y tienes {$available} disponibles para este tipo.");
            if (!$this->db->table('ticket_types')->where('event_id',$id)->where('id',$typeId)->update($data)) throw new RuntimeException('No se pudo actualizar el tipo.');
            $this->audit($actor,$id,'tickets.type.update');
        });
    }

    public function deleteType(int $id, int $typeId, int $actor): void
    {
        $this->transaction(function () use ($id,$typeId,$actor) {
            $event=$this->locked($id);
            if ($event['status']!=='DRAFT') throw new InvalidArgumentException('Solo se eliminan tipos en borradores.');
            if (!$this->db->table('ticket_types')->where('event_id',$id)->where('id',$typeId)->delete() || $this->db->affectedRows()!==1) throw new InvalidArgumentException('Tipo inexistente o no eliminable.');
            $this->audit($actor,$id,'tickets.type.delete');
        });
    }

    public function changeStatus(int $id,string $to,int $actor): void
    {
        $this->transaction(function () use ($id,$to,$actor) {
            $event=$this->locked($id);
            if ($event['status']==='OPEN' && in_array($to,['CLOSED','CANCELLED'],true)) throw new InvalidArgumentException('Utiliza el cierre controlado en Supervisión. La cancelación masiva de eventos abiertos requiere tratamiento financiero.');
            if (!EventPolicy::transition($event['status'],$to) || ($to==='OPEN' && $this->allocated($id)<1)) throw new InvalidArgumentException('Transición no permitida o sin tipos de entrada.');
            if($to==='OPEN') foreach($this->db->table('ticket_types')->where('event_id',$id)->get()->getResultArray() as $type) Templates\TemplateRegistry::load($event,$type);
            if (!$this->db->table('events')->where('id',$id)->update(['status'=>$to,'updated_at'=>gmdate('Y-m-d H:i:s')])) throw new RuntimeException('No se pudo cambiar el estado.');
            $this->audit($actor,$id,'tickets.event.status.'.$to);
        });
    }
}
