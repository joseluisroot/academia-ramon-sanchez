<?php
declare(strict_types=1);

namespace App\Services\Tickets\Templates;

use App\Services\Tickets\PrintLayout;
use RuntimeException;

/** Isolated pilot. Never accepts production credentials or changes ticket state. */
final class HybridSampleRenderer
{
    public function render(string $directory, string $format): string
    {
        $config = json_decode(file_get_contents($directory . '/template.json') ?: '', true, 512, JSON_THROW_ON_ERROR);
        $background = $directory . '/background.png';
        $info = is_readable($background) ? getimagesize($background) : false;
        if (!$info || $info[2] !== IMAGETYPE_PNG || $info[0] * 3 !== $info[1] * 2) {
            throw new RuntimeException('Se requiere el arte PNG original, proporción 2:3.');
        }
        if ($config['width_mm'] !== PrintLayout::WIDTH || $config['height_mm'] !== PrintLayout::HEIGHT) {
            throw new RuntimeException('Dimensiones de plantilla incompatibles.');
        }
        [$w,$h,$count] = PrintLayout::page($format);
        $pdf = new \TCPDF('P','mm',[$w,$h],true,'UTF-8',false);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(0,0,0);
        $pdf->SetAutoPageBreak(false,0);
        $pdf->SetTitle('ARS Tickets - Muestra híbrida sin validez');
        $pdf->AddPage('P',[$w,$h]);
        for ($i=0;$i<$count;$i++) {
            [, $x, $y] = PrintLayout::position($format,$i);
            $pdf->Image($background,$x,$y,PrintLayout::WIDTH,PrintLayout::HEIGHT,'PNG');
            $pdf->SetTextColor(7,27,73);
            $text = static function(array $f,string $value,string $family,string $style) use($pdf,$x,$y): void {
                $pdf->SetFont($family,$style,$f['font_size']);
                $pdf->SetXY($x+$f['x'],$y+$f['y']);
                $pdf->Cell($f['width'],$f['height'],$value,0,0,'L',false,'',1);
            };
            $fields=$config['fields'];
            $text($fields['serial'],'N.º '.str_pad((string)(125+$i),6,'0',STR_PAD_LEFT),'dejavuserif','B');
            $text($fields['manual_label'],'Código de muestra','dejavusans','');
            $text($fields['manual_code'],'XXXX-XXXX-XXXX-'.str_pad((string)($i+1),4,'0',STR_PAD_LEFT),'dejavusans','B');
            $qr=$fields['qr'];
            $pad=($qr['area_size']-$qr['matrix_size'])/2;
            $pdf->SetFillColor(255,255,255);
            $pdf->Rect($x+$qr['x'],$y+$qr['y'],$qr['area_size'],$qr['area_size'],'F');
            // Same approximate payload length as an official ticket, but invalid prefix.
            $payload='TEST:'.hash('sha256','ars-hybrid-sample-'.($i+1));
            $pdf->write2DBarcode($payload,'QRCODE,M',$x+$qr['x']+$pad,$y+$qr['y']+$pad,$qr['matrix_size'],$qr['matrix_size'],['border'=>0,'padding'=>0,'fgcolor'=>[0,0,0],'bgcolor'=>false],'N');
            $pdf->SetFont('dejavusans','B',7);
            $pdf->SetTextColor(160,30,30);
            $pdf->SetXY($x+9,$y+136);
            $pdf->Cell(46,3,'MUESTRA NO VÁLIDA',0,0,'L',false,'',1);
        }
        return $pdf->Output('','S');
    }
}
