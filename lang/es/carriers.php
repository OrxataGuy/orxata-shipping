<?php

return [
    'errors' => [
        'cannot_cancel' => 'Este envío ya no se puede cancelar.',
        'invalid_credentials' => 'El transportista no acepta estas credenciales. Revísalas y vuelve a ponerlas.',
        'label_unavailable' => 'Ahora no se puede abrir la etiqueta. Prueba otra vez dentro de un rato.',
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

    'fedex-test' => [
        'description' => 'El entorno de pruebas de FedEx: los envíos no existen y no cuestan nada. Un bulto, dentro de España.',
        'hint' => 'Necesitas dos proyectos en developer.fedex.com, porque FedEx separa el seguimiento. Uno con las API de envíos (Ship), tarifas (Rates and Transit Times) y recogidas (Pickup Request), y otro con Basic Integrated Visibility. Copia las claves de prueba (Test Key), no las de producción. FedEx contesta con datos de ejemplo: el precio, la etiqueta y el seguimiento no serán los de tu envío.',
        'fields' => [
            'api_key' => 'Clave de API de envíos',
            'secret_key' => 'Clave secreta de envíos',
            'account_number' => 'Número de cuenta de pruebas (9 cifras)',
            'tracking_api_key' => 'Clave de API de seguimiento',
            'tracking_secret_key' => 'Clave secreta de seguimiento',
        ],
        'errors' => [
            'address_too_long' => 'FedEx admite 105 letras para la calle y 35 para la población. Acorta la dirección.',
            'forbidden' => 'FedEx no da permiso para esta gestión. Comprueba que tu proyecto de developer.fedex.com tiene activada la API que hace falta.',
            'label_lost' => 'FedEx solo da la etiqueta al crear el envío, y esta no nos llegó. Cancela el envío y crea otro.',
            'not_cancelled' => 'FedEx no ha cancelado el envío.',
            'not_found' => 'FedEx no encuentra este envío.',
            'one_parcel' => 'Con FedEx, de momento solo se puede enviar un bulto.',
            'only_spain' => 'Con FedEx, de momento solo se puede enviar dentro de España.',
            'rejected' => 'FedEx no lo acepta: :message',
            'rejected_without_reason' => 'FedEx no lo acepta y no dice por qué.',
        ],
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
