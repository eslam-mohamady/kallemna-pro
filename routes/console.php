<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('kallimna:about', function () {
    $this->info('Kallimna Pro - real-time chat course project.');
})->purpose('Show project info');
