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
        $errors=self::differences($event,$type,$config['fixed']);
        if($errors) throw new InvalidArgumentException('Plantilla incompatible. '.implode(' | ',$errors));
        $bytes=file_get_contents($background);
        if($bytes===false || $bytes==='') throw new RuntimeException('No se pudo leer el arte maestro.');
        return ['config'=>$config,'background'=>$background,'image_data'=>$bytes,'fingerprint'=>hash('sha256',hash('sha256',$raw).hash('sha256',$bytes))];
    }
    public static function fixed(): array
    {
        $raw=file_get_contents(ROOTPATH.'resources/tickets/templates/gala-premios-2026/v1/template.json');
        return json_decode($raw?:'',true,512,JSON_THROW_ON_ERROR)['fixed'];
    }

    public static function differences(array $event,array $type,array $fixed): array
    {
        $normalize=static fn(string $s):string=>mb_strtolower(trim(preg_replace('/\s+/u',' ',$s)));
        $venue=static fn(string $s):string=>preg_replace('/^instalaciones de (la )?/u','',$normalize($s));
        $local=EventPolicy::local($event['starts_at']);
        $checks=[
            ['Nombre',$event['name'],$fixed['name'],$normalize($event['name'])===$normalize($fixed['name'])],
            ['Fecha',substr($local,0,10),substr($fixed['starts_at'],0,10),substr($local,0,10)===substr($fixed['starts_at'],0,10)],
            ['Hora',substr($local,11),substr($fixed['starts_at'],11),substr($local,11)===substr($fixed['starts_at'],11)],
            ['Lugar',$event['venue'],$fixed['venue'],$venue($event['venue'])===$venue($fixed['venue'])],
            ['Precio',(string)$type['price'],$fixed['price'],number_format((float)$type['price'],2,'.','')===$fixed['price']],
            ['Adultos',(string)$type['adult_qty'],(string)$fixed['adult_qty'],(int)$type['adult_qty']===$fixed['adult_qty']],
            ['Alumnos',(string)$type['student_qty'],(string)$fixed['student_qty'],(int)$type['student_qty']===$fixed['student_qty']],
        ];
        $errors=[];
        foreach($checks as [$label,$actual,$expected,$ok]) if(!$ok) $errors[]=$label.': registrado «'.$actual.'»; esperado «'.$expected.'».';
        return $errors;
    }
}
