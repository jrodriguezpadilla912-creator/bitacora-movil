<?php

return [
    /*
    | Días que el negocio conserva el acceso a la plataforma después de la fecha de fin
    | mientras Stripe reintenta el cobro de la renovación.
    */
    'dias_gracia' => (int) env('GESTOR_DIAS_GRACIA', 5),

    /*
    | Días antes del vencimiento en que se avisa por correo a los negocios
    | que NO tienen renovación automática.
    */
    'avisos_vencimiento' => [7, 1],

    // Correo donde llegan copias de avisos importantes (pagos fallidos). Vacío = no enviar.
    'correo_admin' => env('GESTOR_CORREO_ADMIN'),

    // Enviar notificaciones push a la app de los clientes (servicio de Expo).
    'push_habilitado' => (bool) env('GESTOR_PUSH_HABILITADO', true),

    // Horas antes de la cita en que se manda el recordatorio.
    'horas_recordatorio' => (int) env('GESTOR_HORAS_RECORDATORIO', 24),
];
