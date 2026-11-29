<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
final class CreateTicketSupervision extends Migration
{
    private function make(string $name,array $fields,array $foreign,array $unique=[]):void
    {
        if ($this->db->tableExists($name)) {
            // MySQL DDL may survive a failed migration. Check the existing schema
            // before resuming; never drop a table or silently accept missing keys.
            $columns = $this->db->getFieldNames($name);
            $expected = array_merge(['id'], array_keys($fields));
            if (array_diff($expected, $columns) || array_diff($columns, $expected)) {
                throw new \RuntimeException("Unexpected columns in {$name}; inspect schema before resuming.");
            }
            $table = $this->db->prefixTable($name);
            $keys = $this->db->query('SELECT INDEX_NAME, NON_UNIQUE, COLUMN_NAME, SEQ_IN_INDEX FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY SEQ_IN_INDEX', [$table])->getResultArray();
            $indexes = [];
            foreach ($keys as $key) {
                $indexes[$key['INDEX_NAME']]['columns'][] = $key['COLUMN_NAME'];
                $indexes[$key['INDEX_NAME']]['unique'] = (int)$key['NON_UNIQUE'] === 0;
            }
            $hasUnique = static function (string $field) use ($indexes): bool {
                foreach ($indexes as $index) {
                    if ($index['unique'] && $index['columns'] === [$field]) return true;
                }
                return false;
            };
            if (($indexes['PRIMARY']['columns'] ?? []) !== ['id']) {
                throw new \RuntimeException("Missing expected primary key in {$name}.");
            }
            foreach ($unique as $field) {
                if (!$hasUnique($field)) throw new \RuntimeException("Missing unique key {$name}.{$field}.");
            }
            $fks = $this->db->query('SELECT COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL', [$table])->getResultArray();
            foreach ($foreign as $field => $target) {
                $found = false;
                foreach ($fks as $fk) {
                    if ($fk['COLUMN_NAME'] === $field && $fk['REFERENCED_TABLE_NAME'] === $this->db->prefixTable($target) && $fk['REFERENCED_COLUMN_NAME'] === 'id') $found = true;
                }
                if (!$found) throw new \RuntimeException("Missing foreign key {$name}.{$field}.");
            }
            return;
        }
        $this->forge->addField(['id'=>['type'=>'INT','unsigned'=>true,'auto_increment'=>true]]+$fields);
        $this->forge->addPrimaryKey('id');
        if (!in_array('event_id', $unique, true)) $this->forge->addKey('event_id');
        foreach($foreign as $field=>$table)$this->forge->addForeignKey($field,$table,'id','RESTRICT','RESTRICT');
        foreach($unique as $field)$this->forge->addUniqueKey($field);
        $this->forge->createTable($name,false,['ENGINE'=>'InnoDB']);
    }
    public function up():void
    {
        $id=['type'=>'INT','unsigned'=>true];$nullable=$id+['null'=>true];$time=['type'=>'DATETIME'];$note=['type'=>'VARCHAR','constraint'=>500];
        $this->make('ticket_incidents',['event_id'=>$id,'ticket_id'=>$nullable,'actor_id'=>$id,'description'=>$note,'status'=>['type'=>'VARCHAR','constraint'=>12,'default'=>'OPEN'],'resolution'=>$note+['null'=>true],'resolved_by'=>$nullable,'resolved_at'=>$time+['null'=>true],'created_at'=>$time],['event_id'=>'events','ticket_id'=>'tickets','actor_id'=>'users','resolved_by'=>'users']);
        $this->make('ticket_cancellations',['event_id'=>$id,'ticket_id'=>$id,'actor_id'=>$id,'reason'=>$note,'refund_amount'=>['type'=>'DECIMAL','constraint'=>'12,2'],'refund_reference'=>$note+['null'=>true],'created_at'=>$time],['event_id'=>'events','ticket_id'=>'tickets','actor_id'=>'users'],['ticket_id']);
        $this->make('ticket_event_closures',['event_id'=>$id,'actor_id'=>$id,'snapshot_json'=>['type'=>'TEXT'],'reference'=>$note,'created_at'=>$time],['event_id'=>'events','actor_id'=>'users'],['event_id']);
    }
    public function down():void{foreach(['ticket_event_closures','ticket_cancellations','ticket_incidents'] as $name)$this->forge->dropTable($name,true);}
}
