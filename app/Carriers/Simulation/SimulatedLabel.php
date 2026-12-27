<?php

namespace App\Carriers\Simulation;

use App\Carriers\Data\ShipmentDetails;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * The label of a fictional carrier: one 10 x 15 cm page per parcel, the size of label printers.
 */
class SimulatedLabel
{
    /** 10 x 15 cm in points, the unit of PDF files. */
    private const array PAPER = [0, 0, 283.46, 425.20];

    /**
     * Code 39: each character is five bars and the four gaps between them, narrow or wide.
     * Only the characters in the fictional tracking numbers, and the asterisk that marks both ends.
     */
    private const array CODE_39 = [
        '0' => 'nnnwwnwnn', '1' => 'wnnwnnnnw', '2' => 'nnwwnnnnw', '3' => 'wnwwnnnnn', '4' => 'nnnwwnnnw',
        '5' => 'wnnwwnnnn', '6' => 'nnwwwnnnn', '7' => 'nnnwnnwnw', '8' => 'wnnwnnwnn', '9' => 'nnwwnnwnn',
        'B' => 'nnwnnwnnw', 'G' => 'nnnnnwwnw', 'L' => 'nnwnnnnww', 'R' => 'wnnnnnwwn', '-' => 'nwnnnnwnw',
        '*' => 'nwnnwnwnn',
    ];

    public static function pdf(string $carrier, string $trackingNumber, ShipmentDetails $details): string
    {
        // The fonts are the only files it may read, and the disk of the app can be read-only.
        $pdf = new Dompdf(new Options([
            'defaultFont' => 'DejaVu Sans',
            'fontCache' => sys_get_temp_dir(),
            'isRemoteEnabled' => false,
        ]));

        $pdf->setPaper(self::PAPER);
        $pdf->loadHtml(view('labels.simulated', [
            'carrier' => $carrier,
            'trackingNumber' => $trackingNumber,
            'details' => $details,
            'barcode' => 'data:image/svg+xml;base64,'.base64_encode(self::barcode($trackingNumber)),
        ])->render());
        $pdf->render();

        return (string) $pdf->output();
    }

    /**
     * The tracking number as an SVG image that a barcode reader understands.
     */
    public static function barcode(string $text): string
    {
        $bars = '';
        $x = 0;

        foreach (str_split("*{$text}*") as $character) {
            foreach (str_split(self::CODE_39[$character]) as $position => $size) {
                $width = $size === 'w' ? 3 : 1;

                if ($position % 2 === 0) {
                    $bars .= "<rect x=\"{$x}\" y=\"0\" width=\"{$width}\" height=\"60\"/>";
                }

                $x += $width;
            }

            // The gap between two characters.
            $x++;
        }

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"{$x}\" height=\"60\" viewBox=\"0 0 {$x} 60\">{$bars}</svg>";
    }
}
