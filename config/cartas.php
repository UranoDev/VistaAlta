<?php

return [
    /*
     * La llave privada con la que se sellan las Cartas de No Adeudo: 32 bytes en
     * base64 (`php artisan cartas:llave`). Vive solo en el .env del servidor. Si
     * se cambia o se pierde, las cartas ya emitidas dejan de validar.
     */
    'llave' => env('CARTAS_LLAVE'),
];
