<?php

use Illuminate\Support\Facades\Schedule;

// Cola (`QUEUE_CONNECTION=database`): sin workers permanentes en hosting compartido, el cron del hosting
// (`* * * * * php artisan schedule:run`) la vacía cada minuto y termina (`--stop-when-empty`).
// `--max-time` la corta antes del siguiente minuto para no solaparse.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping();
