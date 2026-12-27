<?php

return [
    'errors' => [
        'cannot_cancel' => 'Este envío ya no se puede cancelar.',
        'invalid_credentials' => 'El transportista no acepta estas credenciales. Revísalas y vuelve a ponerlas.',
        'no_label' => 'Este envío no tiene etiqueta.',
        'not_active' => 'Este transportista no está activado. Actívalo para gestionar sus envíos.',
        'not_registered_yet' => 'El transportista todavía no tiene este envío. Espera unos minutos y vuelve a comprobarlo.',
        'pickup_not_possible' => 'Ya no se puede pedir una recogida para este envío.',
        'status_changed' => 'El estado del envío ha cambiado mientras tanto. Revísalo antes de seguir.',
        'unavailable' => 'El transportista no responde. Prueba otra vez dentro de un rato.',
    ],

    'label' => [
        'fictional' => 'Etiqueta de ejemplo. Transportista ficticio: no sirve para enviar.',
        'filename' => 'etiqueta-:number.pdf',
        'parcel' => 'Bulto :number de :total',
        'recipient' => 'Destinatario',
        'sender' => 'Remitente',
        'weight' => ':kilos kg en total',
    ],

    'garbi' => [
        'description' => 'Rápido. Un solo bulto de hasta 20 kg, dentro de la península.',
        'hint' => 'Es un transportista ficticio: sirve cualquier clave que empiece por GARBI-, por ejemplo GARBI-1234.',
        'fields' => [
            'api_key' => 'Clave de API',
        ],
        'errors' => [
            'ALREADY_COLLECTED' => 'Garbí Express ya ha recogido el envío y no deja cancelarlo.',
            'CLOSED_ON_WEEKENDS' => 'Garbí Express no recoge en fin de semana.',
            'NOTHING_LEFT' => 'Este envío ya ha terminado su recorrido.',
            'NOT_FOUND' => 'Garbí Express no encuentra este envío.',
            'ONE_PIECE_ONLY' => 'Garbí Express solo admite un bulto por envío.',
            'OVERWEIGHT' => 'Garbí Express admite 20 kg como máximo.',
            'SLOT' => 'Garbí Express recoge de 9:00 a 14:00 o de 15:00 a 19:00. Elige un horario que incluya uno de los dos tramos completos.',
            'TOO_SOON' => 'Garbí Express recoge a partir del día siguiente.',
            'ZONE_NOT_SERVED' => 'Garbí Express solo entrega en la península.',
        ],
    ],

    'llevant' => [
        'description' => 'Más lento, para envíos grandes. Hasta 10 bultos y 300 kg, a España, Portugal y Francia.',
        'hint' => 'Es un transportista ficticio: sirve cualquier usuario, una contraseña de 4 letras o más y un código de 6 cifras, por ejemplo 123456.',
        'fields' => [
            'username' => 'Usuario',
            'password' => 'Contraseña',
            'customer_code' => 'Código de cliente',
        ],
        'errors' => [
            '21' => 'Llevant Cargo no entrega en ese país.',
            '22' => 'Llevant Cargo admite 10 bultos como máximo.',
            '23' => 'Llevant Cargo admite 300 kg como máximo.',
            '31' => 'Llevant Cargo ya tiene el envío en camino y no deja cancelarlo.',
            '32' => 'Este envío ya ha terminado su recorrido.',
            '40' => 'Llevant Cargo no encuentra este envío.',
            '51' => 'Llevant Cargo necesita dos días de antelación para recoger.',
            '52' => 'Llevant Cargo solo recoge por la mañana, de 8:00 a 14:00.',
            '53' => 'Llevant Cargo no recoge en domingo.',
            '99' => 'Llevant Cargo no entiende la petición.',
        ],
    ],
];
