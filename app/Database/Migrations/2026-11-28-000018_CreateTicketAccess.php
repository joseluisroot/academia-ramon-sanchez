<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
final class CreateTicketAccess extends Migration
{
    public function up():void
    {
        $id=['type'=>'INT','unsigned'=>true];$time=['type'=>'DATETIME'];
        $this->forge->addField(['id'=>$id+['auto_increment'=>true],'event_id'=>$id,'ticket_id'=>$id+['null'=>true],'operator_id'=>$id,'point_id'=>$id,'request_id'=>['type'=>'CHAR','constraint'=>32],'operation'=>['type'=>'VARCHAR','constraint'=>12],'result'=>['type'=>'VARCHAR','constraint'=>32],'adult_qty'=>$id+['default'=>0],'student_qty'=>$id+['default'=>0],'payload_hash'=>['type'=>'CHAR','constraint'=>64],'response_json'=>['type'=>'TEXT'],'created_at'=>$time]);
        $this->forge->addPrimaryKey('id');$this->forge->addUniqueKey(['event_id','operator_id','request_id']);$this->forge->addKey(['ticket_id','result']);$this->forge->addKey(['event_id','created_at']);
        foreach(['event_id'=>'events','ticket_id'=>'tickets','operator_id'=>'users','point_id'=>'event_access_points'] as $key=>$table)$this->forge->addForeignKey($key,$table,'id','RESTRICT','RESTRICT');
        $this->forge->createTable('ticket_scan_logs',false,['ENGINE'=>'InnoDB']);
    }
    public function down():void{$this->forge->dropTable('ticket_scan_logs',true);}
}
