<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('loans:mark-overdue')->daily()->withoutOverlapping();
Schedule::command('investments:settle-matured')->daily()->withoutOverlapping();
Schedule::command('aml:monitor')->daily()->withoutOverlapping();
