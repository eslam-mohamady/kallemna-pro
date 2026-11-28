<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/chat', function () {
    return view('chat');
});

Route::get('/ping/{text?}', function (string $text = 'ping') {
    broadcast(new \App\Events\TestPing($text));

    return ['sent' => $text];
});
