<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
final class AddTicketGraphicTemplate extends Migration
{
    public function up():void
    {
        if(!$this->db->fieldExists('graphic_template','ticket_types')) $this->forge->addColumn('ticket_types',['graphic_template'=>['type'=>'VARCHAR','constraint'=>64,'default'=>'standard']]);
        if(!$this->db->fieldExists('graphic_fingerprint','tickets')) $this->forge->addColumn('tickets',['graphic_fingerprint'=>['type'=>'CHAR','constraint'=>64,'null'=>true]]);
    }
    public function down():void
    {
        throw new \RuntimeException('Migración de trazabilidad no reversible automáticamente.');
    }
}
