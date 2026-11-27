<?php

use App\Services\AgendaService;
use App\Services\MembresiaService;
use App\Services\SuscripcionService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('suscripciones:vencer', function (SuscripcionService $servicio) {
    $total = $servicio->marcarVencidas()->count();
    $this->info("Suscripciones marcadas como vencidas: {$total}");
})->purpose('Marca como vencidas las suscripciones cuya fecha de fin (más días de gracia) ya pasó');

Artisan::command('suscripciones:avisar', function (SuscripcionService $servicio) {
    $total = $servicio->avisarVencimientos();
    $this->info("Avisos de vencimiento enviados: {$total}");
})->purpose('Avisa por correo a los negocios sin renovación automática que su plan está por vencer');

Schedule::command('suscripciones:vencer')->dailyAt('00:05');
Schedule::command('suscripciones:avisar')->dailyAt('09:00');

Artisan::command('membresias:actualizar', function (MembresiaService $servicio) {
    $r = $servicio->actualizarEstados();
    $this->info("Membresías vencidas: {$r['vencidas']} · renovaciones activadas: {$r['activadas']}");
})->purpose('Vence las membresías de clientes que terminaron y activa las renovaciones programadas');

Schedule::command('membresias:actualizar')->dailyAt('00:10');

Artisan::command('citas:recordatorios', function (AgendaService $agenda) {
    $this->info('Recordatorios enviados: '.$agenda->enviarRecordatorios());
})->purpose('Avisa a los clientes de sus citas confirmadas de las próximas horas');

Artisan::command('membresias:avisar', function (MembresiaService $servicio) {
    $this->info('Avisos de membresía por vencer: '.$servicio->avisarVencimientos());
})->purpose('Avisa en la app a los clientes cuya membresía vence en 3 días');

Schedule::command('citas:recordatorios')->everyFifteenMinutes();
Schedule::command('membresias:avisar')->dailyAt('10:00');
