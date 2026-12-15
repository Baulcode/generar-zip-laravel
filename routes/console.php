<?php

use Illuminate\Support\Facades\Schedule;

// Borra cada hora los ZIP con más de 24 h. En producción, añade al cron:
// * * * * * cd /ruta/al/proyecto && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('zips:limpiar')->hourly()->withoutOverlapping();
