<?php
declare(strict_types=1);
namespace App\Services\Tickets\Templates;
use App\Services\Tickets\PrintLayout;
final class HybridTicketRenderer
{
    public static function draw(\TCPDF $pdf,array $template,array $card,float $x,float $y,bool $preview):void
    {
        $config=$template['config'];$background='@'.$template['image_data'];
            $pdf->Image($background,$x,$y,PrintLayout::WIDTH,PrintLayout::HEIGHT,'PNG');
            $pdf->SetTextColor(7,27,73);
            $text = static function(array $f,string $value,string $family,string $style) use($pdf,$x,$y): void {
                $pdf->SetFont($family,$style,$f['font_size']);
                $pdf->SetXY($x+$f['x'],$y+$f['y']);
                $pdf->Cell($f['width'],$f['height'],$value,0,0,'L',false,'',1);
            };
            $fields=$config['fields'];
            $text($fields['serial'],'N.º '.str_pad((string)$card['serial'],6,'0',STR_PAD_LEFT),'dejavuserif','B');
            $text($fields['manual_label'],$preview?'Código de muestra':'Código manual','dejavusans','');
            $text($fields['manual_code'],$preview?'XXXX-XXXX-XXXX-0000':implode('-',str_split($card['manual'],4)),'dejavusans','B');
            $qr=$fields['qr'];
            $pad=($qr['area_size']-$qr['matrix_size'])/2;
            $pdf->SetFillColor(255,255,255);
            $pdf->Rect($x+$qr['x'],$y+$qr['y'],$qr['area_size'],$qr['area_size'],'F');
            // Same approximate payload length as an official ticket, but invalid prefix.
            $payload=$preview?'TEST:'.hash('sha256',(string)$card['serial']):PrintLayout::qrPayload($card['token']);
            $pdf->write2DBarcode($payload,'QRCODE,M',$x+$qr['x']+$pad,$y+$qr['y']+$pad,$qr['matrix_size'],$qr['matrix_size'],['border'=>0,'padding'=>0,'fgcolor'=>[0,0,0],'bgcolor'=>false],'N');
            if ($preview) {
            $pdf->SetFont('dejavusans','B',7);
            $pdf->SetTextColor(160,30,30);
            $pdf->SetXY($x+9,$y+136);
            $pdf->Cell(46,3,'MUESTRA NO VÁLIDA',0,0,'L',false,'',1);
            }
    }
}
