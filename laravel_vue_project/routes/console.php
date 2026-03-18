<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('workflows:schedule')->everyMinute();
