<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
final class CreateTicketSupervision extends Migration
{
    private function make(string $name,array $fields,array $foreign,array $unique=[]):void
    {
        $this->forge->addField(['id'=>['type'=>'INT','unsigned'=>true,'auto_increment'=>true]]+$fields);
        $this->forge->addPrimaryKey('id');$this->forge->addKey('event_id');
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
