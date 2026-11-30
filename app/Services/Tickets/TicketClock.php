<?php
declare(strict_types=1);
namespace App\Services\Tickets;

use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final class TicketClock
{
    public static function resolve(string $environment,bool $enabled,string $database,string $allowedDatabase,int $eventId,int $allowedEvent,string $local):?string
    {
        if(!$enabled || !in_array($environment,['development','testing'],true)) return null;
        if($allowedEvent<1 || $eventId!==$allowedEvent) return null;
        if($database==='' || $database!==$allowedDatabase || !preg_match('/(?:^|_)(?:qa|test|testing)(?:_|$)/iD',$database)){
            throw new InvalidArgumentException('QA requiere una base de datos independiente identificada como qa, test o testing.');
        }
        $date=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$local,new DateTimeZone('America/El_Salvador'));
        if(!$date || $date->format('Y-m-d H:i:s')!==$local) throw new InvalidArgumentException('Fecha QA inválida: utiliza YYYY-MM-DD HH:MM:SS (El Salvador).');
        return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    public static function simulated(BaseConnection $db,int $eventId):?string
    {
        return self::resolve(
            ENVIRONMENT,
            filter_var(env('ARS_TICKETS_QA_MODE',false),FILTER_VALIDATE_BOOLEAN),
            (string)$db->getDatabase(),
            (string)env('ARS_TICKETS_QA_DATABASE',''),
            $eventId,
            (int)env('ARS_TICKETS_QA_EVENT_ID',0),
            (string)env('ARS_TICKETS_QA_DATETIME','')
        );
    }
}
