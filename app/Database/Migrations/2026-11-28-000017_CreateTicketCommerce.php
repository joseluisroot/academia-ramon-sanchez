<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
final class CreateTicketCommerce extends Migration
{
    private function table(string $name,array $fields,array $keys,array $foreign,array $unique=[]):void
    {
        $this->forge->addField(['id'=>['type'=>'INT','unsigned'=>true,'auto_increment'=>true]]+$fields);
        $this->forge->addPrimaryKey('id');
        foreach($keys as $key)$this->forge->addKey($key);
        foreach($unique as $key)$this->forge->addUniqueKey($key);
        foreach($foreign as $field=>$table)$this->forge->addForeignKey($field,$table,'id','RESTRICT','RESTRICT');
        $this->forge->createTable($name,false,['ENGINE'=>'InnoDB']);
    }
    public function up():void
    {
        $id=['type'=>'INT','unsigned'=>true];$optional=$id+['null'=>true];$time=['type'=>'DATETIME'];$money=['type'=>'DECIMAL','constraint'=>'12,2'];
        $name=['type'=>'VARCHAR','constraint'=>150];$note=['type'=>'VARCHAR','constraint'=>200,'null'=>true];
        $this->table('ticket_sellers',['event_id'=>$id,'name'=>$name,'contact'=>$note,'actor_id'=>$id,'created_at'=>$time],['event_id'],['event_id'=>'events','actor_id'=>'users'],[['event_id','name']]);
        $this->table('ticket_assignments',['ticket_id'=>$id,'seller_id'=>$id,'actor_id'=>$id,'assigned_at'=>$time,'returned_at'=>$time+['null'=>true],'returned_by'=>$optional],['ticket_id','seller_id'],['ticket_id'=>'tickets','seller_id'=>'ticket_sellers','actor_id'=>'users','returned_by'=>'users']);
        $this->table('ticket_sales',['ticket_id'=>$id,'seller_id'=>$optional,'buyer_name'=>$name,'buyer_contact'=>$note,'amount'=>$money,'method'=>['type'=>'VARCHAR','constraint'=>16],'reason'=>$note,'actor_id'=>$id,'created_at'=>$time],['seller_id'],['ticket_id'=>'tickets','seller_id'=>'ticket_sellers','actor_id'=>'users'],['ticket_id']);
        $this->table('ticket_settlements',['seller_id'=>$id,'amount'=>$money,'reference'=>$note,'actor_id'=>$id,'created_at'=>$time],['seller_id'],['seller_id'=>'ticket_sellers','actor_id'=>'users']);
        $this->table('ticket_commerce_requests',['event_id'=>$id,'actor_id'=>$id,'request_id'=>['type'=>'CHAR','constraint'=>32],'payload_hash'=>['type'=>'CHAR','constraint'=>64],'created_at'=>$time],[],['event_id'=>'events','actor_id'=>'users'],[['event_id','actor_id','request_id']]);
    }
    public function down():void
    {
        foreach(['ticket_commerce_requests','ticket_settlements','ticket_sales','ticket_assignments','ticket_sellers'] as $name)$this->forge->dropTable($name,true);
    }
}
