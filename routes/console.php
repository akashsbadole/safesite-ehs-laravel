<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('ehs:send-reminders')->dailyAt('07:00')->withoutOverlapping();
