<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('outbox:work')->everyMinute()->withoutOverlapping();
Schedule::command('metrics:rollup')->dailyAt('01:10');
