<?php
declare(strict_types=1);
namespace App\Services\Tickets\Templates;
use App\Services\Tickets\EventPolicy;
use InvalidArgumentException;
use RuntimeException;
final class TemplateRegistry
{
    public const STANDARD='standard';
    public const GALA='gala-premios-2026-v1';
    public static function options(): array
    {
        return [self::STANDARD=>'Diseño institucional automático',self::GALA=>'Gala de Premios 2026 — V1'];
    }
    public static function key(array $type): string
    {
        $key=$type['graphic_template']??self::STANDARD;
        if(!is_string($key)||!array_key_exists($key,self::options())) throw new InvalidArgumentException('Plantilla desconocida.');
        return $key;
    }
    public static function load(array $event,array $type): ?array
    {
        if(self::key($type)===self::STANDARD) return null;
        $dir=ROOTPATH.'resources/tickets/templates/gala-premios-2026/v1/';
        $raw=file_get_contents($dir.'template.json');
        $config=json_decode($raw?:'',true,512,JSON_THROW_ON_ERROR);
        $background=$dir.'background.png';
        $info=is_readable($background)?getimagesize($background):false;
        if(!$info||$info[2]!==IMAGETYPE_PNG||$info[0]*3!==$info[1]*2) throw new RuntimeException('Arte de plantilla inválido.');
        $fixed=$config['fixed'];
        $normalize=static fn(string $s):string=>mb_strtolower(trim(preg_replace('/\s+/u',' ',$s)));
        if($normalize($event['name'])!==$normalize($fixed['name']) || EventPolicy::local($event['starts_at'])!==$fixed['starts_at'] || $normalize($event['venue'])!==$normalize($fixed['venue']) || number_format((float)$type['price'],2,'.','')!==$fixed['price'] || (int)$type['adult_qty']!==$fixed['adult_qty'] || (int)$type['student_qty']!==$fixed['student_qty']) throw new InvalidArgumentException('Los datos de la gala no coinciden con el arte fijo: revisa nombre, fecha, hora, lugar, precio y beneficios.');
        return ['config'=>$config,'background'=>$background,'fingerprint'=>hash('sha256',hash('sha256',$raw).hash_file('sha256',$background))];
    }
}
