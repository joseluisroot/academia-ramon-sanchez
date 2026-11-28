<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
final class CreateTicketPrintJobs extends Migration
{
    public function up(): void
    {
        $fk=['type'=>'INT','unsigned'=>true];
        $this->forge->addField([
            'id'=>['type'=>'INT','unsigned'=>true,'auto_increment'=>true],
            'event_id'=>$fk,'batch_id'=>$fk,'actor_id'=>$fk,
            'first_serial'=>$fk,'last_serial'=>$fk,'quantity'=>$fk,
            'format'=>['type'=>'VARCHAR','constraint'=>12],
            'mode'=>['type'=>'VARCHAR','constraint'=>12],
            'reason'=>['type'=>'VARCHAR','constraint'=>200,'null'=>true],
            'pdf_hash'=>['type'=>'CHAR','constraint'=>64],
            'created_at'=>['type'=>'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['event_id','batch_id']);
        foreach(['event_id'=>'events','batch_id'=>'ticket_batches','actor_id'=>'users'] as $key=>$table) $this->forge->addForeignKey($key,$table,'id','RESTRICT','RESTRICT');
        $this->forge->createTable('ticket_print_jobs',false,['ENGINE'=>'InnoDB']);
    }
    public function down():void { $this->forge->dropTable('ticket_print_jobs',true); }
}
