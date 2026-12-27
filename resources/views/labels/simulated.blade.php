{{-- Turned into a PDF by SimulatedLabel. Dompdf only understands simple CSS: tables, no flex or grid. --}}
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <title>{{ $trackingNumber }}</title>
        <style>
            @page { margin: 14pt; }
            body { margin: 0; font-family: 'DejaVu Sans'; font-size: 8pt; color: #000; }
            table { width: 100%; border-collapse: collapse; }
            td { padding: 0; vertical-align: top; }
            .page { page-break-after: always; }
            .page:last-child { page-break-after: auto; }
            .carrier { font-size: 15pt; font-weight: bold; }
            .right { text-align: right; }
            .box { border-top: 1.5pt solid #000; padding: 7pt 0; }
            .title { font-size: 6.5pt; text-transform: uppercase; }
            .recipient { font-size: 11pt; }
            .postal { font-size: 21pt; font-weight: bold; }
            .barcode { width: 255pt; height: 52pt; }
            .center { text-align: center; }
            .notice { border: 1pt solid #000; padding: 4pt; font-size: 7pt; text-align: center; }
        </style>
    </head>
    <body>
        @foreach (range(1, $details->parcels) as $parcel)
            <div class="page">
                <table>
                    <tr>
                        <td class="carrier">{{ $carrier }}</td>
                        <td class="right">
                            {{ __('carriers.label.parcel', ['number' => $parcel, 'total' => $details->parcels]) }}<br>
                            {{ __('carriers.label.weight', ['kilos' => Number::format($details->weightGrams / 1000, maxPrecision: 3, locale: 'es')]) }}
                        </td>
                    </tr>
                </table>

                <div class="box">
                    <div class="title">{{ __('carriers.label.sender') }}</div>
                    {{ $details->sender->name }}<br>
                    {{ $details->sender->street }}<br>
                    {{ $details->sender->postalCode }} {{ $details->sender->city }} ({{ $details->sender->country }})<br>
                    {{ $details->sender->phone }}
                </div>

                <div class="box recipient">
                    <div class="title">{{ __('carriers.label.recipient') }}</div>
                    <strong>{{ $details->recipient->name }}</strong><br>
                    {{ $details->recipient->street }}<br>
                    <span class="postal">{{ $details->recipient->postalCode }}</span><br>
                    {{ $details->recipient->city }} ({{ $details->recipient->country }})<br>
                    {{ $details->recipient->phone }}
                </div>

                <div class="box center">
                    <img class="barcode" src="{{ $barcode }}" alt=""><br>
                    {{ $trackingNumber }}
                </div>

                <div class="notice">{{ __('carriers.label.fictional') }}</div>
            </div>
        @endforeach
    </body>
</html>
