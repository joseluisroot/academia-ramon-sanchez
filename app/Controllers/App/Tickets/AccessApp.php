<?php
declare(strict_types=1);
namespace App\Controllers\App\Tickets;
use App\Controllers\BaseController;
use App\Services\Tickets\TicketAvailability;
use CodeIgniter\HTTP\ResponseInterface;
final class AccessApp extends BaseController
{
    private function metadata():ResponseInterface
    {
        return $this->response->setHeader('Cache-Control','no-cache')->setHeader('X-Robots-Tag','noindex,nofollow');
    }
    public function manifest():ResponseInterface
    {
        $res=$this->metadata();
        if(!TicketAvailability::enabled())return $res->setStatusCode(404);
        return $res->setJSON([
            'id'=>site_url('tickets/acceso'),'name'=>'ARS Access','short_name'=>'ARS Access','lang'=>'es',
            'start_url'=>site_url('tickets/acceso'),'scope'=>(rtrim(site_url('tickets'),'/').'/'),'display'=>'standalone',
            'background_color'=>'#f8fafc','theme_color'=>'#071b49',
            'icons'=>array_map(static fn($n)=>['src'=>site_url('tickets/acceso/icon/'.$n).'?v=3','sizes'=>$n.'x'.$n,'type'=>'image/png','purpose'=>'any maskable'],[192,512])
        ])->setContentType('application/manifest+json');
    }
    public function worker():ResponseInterface
    {
        $res=$this->metadata();
        if(!TicketAvailability::enabled())return $res->setStatusCode(404);
        return $res->setHeader('Service-Worker-Allowed',parse_url((rtrim(site_url('tickets'),'/').'/'),PHP_URL_PATH))
            ->setContentType('application/javascript')->setBody("self.addEventListener('install',()=>self.skipWaiting());\nself.addEventListener('activate',e=>e.waitUntil(self.clients.claim()));\nself.addEventListener('fetch',()=>{});\n");
    }
    public function icon(int $size):ResponseInterface
    {
        $res=$this->metadata();
        if(!TicketAvailability::enabled()||!in_array($size,[192,512],true))return $res->setStatusCode(404);
        if(!function_exists('imagecreatetruecolor'))return $res->setStatusCode(503);
        $custom=FCPATH.'assets/img/tickets/ars-access-brand.png';
        $source=is_file($custom)?$custom:FCPATH.'assets/img/brand/escudo-academia-oficial.png';
        $logo=is_file($source)?@imagecreatefrompng($source):false;
        if(!$logo)return $res->setStatusCode(503);
        $im=imagecreatetruecolor($size,$size);
        $navy=imagecolorallocate($im,7,27,73);
        imagefill($im,0,0,$navy);
        imagealphablending($im,true);
        // Fit the complete crest into the maskable safe circle, with no cropping.
        $w=imagesx($logo);$h=imagesy($logo);
        $scale=($size*0.78)/sqrt($w*$w+$h*$h);
        $dw=max(1,(int)round($w*$scale));$dh=max(1,(int)round($h*$scale));
        imagecopyresampled($im,$logo,(int)(($size-$dw)/2),(int)(($size-$dh)/2),0,0,$dw,$dh,$w,$h);
        imagedestroy($logo);
        ob_start();imagepng($im);$bytes=ob_get_clean();imagedestroy($im);
        return $res->setContentType('image/png')->setBody($bytes);
    }
    public function index():ResponseInterface
    {
        $res=$this->response->setHeader('Cache-Control','no-store, private, max-age=0')->setHeader('X-Robots-Tag','noindex,nofollow');
        if(!TicketAvailability::enabled())return $res->setStatusCode(404);
        $u=auth()->user();
        if(!$u||!$u->can('tickets.access')||!$u->can('tickets.validate'))return $res->setStatusCode(403)->setBody('Acceso no autorizado.');
        $query=db_connect()->table('events e')->select('e.id,e.name,e.venue,e.starts_at')->where('e.status','OPEN');
        if(!($u->inGroup('institutional_admin')&&$u->can('events.manage')))$query->join('event_users eu','eu.event_id=e.id')->where(['eu.user_id'=>(int)auth()->id(),'eu.capability'=>'tickets.validate','eu.revoked_at'=>null]);
        $events=$query->orderBy('e.starts_at')->get()->getResultArray();
        return $res->setBody(view('app/tickets/access_app',compact('events')));
    }
}
