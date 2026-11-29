<?php
declare(strict_types=1);
namespace App\Services\Tickets;
use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;
use RuntimeException;
use Throwable;
final class PrintingService
{
    public function __construct(private BaseConnection $db,private TicketSecrets $secrets,private TicketPdf $renderer) {}
    public function generate(int $eventId,int $batchId,int $actor,string $format,string $mode,int $first,int $last,string $reason):array
    {
        if(!$this->db->transBegin()) throw new RuntimeException('No se pudo iniciar la operación.');
        try {
            $table=$this->db->protectIdentifiers($this->db->prefixTable('events'));
            $event=$this->db->query("SELECT * FROM {$table} WHERE id=? FOR UPDATE",[$eventId])->getRowArray();
            $batch=$this->db->table('ticket_batches')->where(['id'=>$batchId,'event_id'=>$eventId])->get()->getRowArray();
            if(!$event || !$batch) throw new InvalidArgumentException('Evento o lote inexistente.');
            PrintPolicy::validate($event['status'],$mode,$format,$first,$last,(int)$batch['first_serial'],(int)$batch['last_serial'],$reason);
            $type=$this->db->table('ticket_types')->where(['id'=>$batch['type_id'],'event_id'=>$eventId])->get()->getRowArray();
            if(!$type) throw new RuntimeException('Tipo inconsistente.');
            $template=Templates\TemplateRegistry::load($event,$type);
            $fingerprint=$template['fingerprint']??null;
            $rows=$this->db->table('tickets')->where(['event_id'=>$eventId,'batch_id'=>$batchId,'type_id'=>$type['id']])->where('serial_number >=',$first)->where('serial_number <=',$last)->orderBy('serial_number','ASC')->get()->getResultArray();
            if(count($rows)!==$last-$first+1) throw new RuntimeException('Rango incompleto.');
            $cards=[];
            foreach($rows as $i=>$row){
                if((int)$row['serial_number']!==$first+$i) throw new RuntimeException('Correlativos inconsistentes.');
                PrintPolicy::assertStatus($mode,$row['status']);
                if($mode==='REPRINT' && ($row['graphic_fingerprint']??null)!==$fingerprint) throw new InvalidArgumentException('La versión gráfica original no coincide; no se permite reimprimir.');
                $secret=$this->secrets->decrypt($row['secret_envelope'],IssuancePolicy::context($eventId,(int)$type['id'],$batchId,(int)$row['serial_number']));
                if(!is_string($secret['token']??null) || !is_string($secret['manual']??null) || !preg_match('/^[a-f0-9]{64}$/D',$secret['token']) || !preg_match('/^[0-9A-HJKMNP-TV-Z]{16}$/D',$secret['manual']) || !hash_equals($row['token_hash'],hash('sha256',$secret['token'])) || !hash_equals($row['manual_hash'],hash('sha256',$secret['manual']))) throw new RuntimeException('Credencial inconsistente.');
                $cards[]=['serial'=>(int)$row['serial_number'],'token'=>$secret['token'],'manual'=>$secret['manual']];
            }
            $pdf=$this->renderer->render($event,$type,$cards,$format,false);
            if(!str_starts_with($pdf,'%PDF-')) throw new RuntimeException('Salida PDF inválida.');
            $now=gmdate('Y-m-d H:i:s');
            $this->insert('ticket_print_jobs',['event_id'=>$eventId,'batch_id'=>$batchId,'actor_id'=>$actor,'first_serial'=>$first,'last_serial'=>$last,'quantity'=>count($rows),'format'=>$format,'mode'=>$mode,'reason'=>$reason===''?null:$reason,'pdf_hash'=>hash('sha256',$pdf),'created_at'=>$now]);
            $job=(int)$this->db->insertID();
            if($mode==='PRINT') foreach($rows as $row){
                if(!$this->db->table('tickets')->where(['id'=>$row['id'],'event_id'=>$eventId,'status'=>'CREATED'])->update(['status'=>'PRINTED','graphic_fingerprint'=>$fingerprint]) || $this->db->affectedRows()!==1) throw new RuntimeException('Estado cambiado durante la operación.');
                $this->insert('ticket_status_history',['ticket_id'=>$row['id'],'actor_id'=>$actor,'from_status'=>'CREATED','to_status'=>'PRINTED','reason'=>'PDF_GENERATED','created_at'=>$now]);
            }
            $this->insert('audit_logs',['actor_user_id'=>$actor,'action'=>$mode==='PRINT'?'tickets.print.generate':'tickets.print.reprint','subject_type'=>'ticket_print_job','subject_id'=>(string)$job,'metadata_json'=>json_encode(['graphic_template'=>Templates\TemplateRegistry::key($type),'graphic_fingerprint'=>$fingerprint],JSON_THROW_ON_ERROR),'created_at'=>$now]);
            if(!$this->db->transStatus() || !$this->db->transCommit()) throw new RuntimeException('No se pudo confirmar la impresión.');
            return ['job'=>$job,'pdf'=>$pdf];
        }catch(Throwable $e){$this->db->transRollback();throw $e;}
    }
    private function insert(string $table,array $data):void
    {
        if(!$this->db->table($table)->insert($data)) throw new RuntimeException('No se pudo registrar la operación.');
    }
}
