<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('attachments:prune')->hourly();
Schedule::command('data:prune-retention')->dailyAt('02:30');
