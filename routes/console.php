<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Schedule;
use App\Jobs\RevokeLocalAdminGroupJob;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->describe('Display an inspiring quote');

// Remove do grupo de admin local os usuários cujas solicitações já expiraram
Artisan::command('solicita:revogar', function () {
    $total = (new RevokeLocalAdminGroupJob)->handle();
    $this->info("Solicitações encerradas: {$total}");
})->describe('Revoga privilégios temporários de administrador local expirados');

// roda dentro do próprio processo do scheduler (não depende de queue worker).
// Requer `php artisan schedule:work` ou cron com `php artisan schedule:run` a cada minuto.
Schedule::command('solicita:revogar')->everyFiveMinutes();
