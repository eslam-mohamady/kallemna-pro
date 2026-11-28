<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/chat', function () {
    return view('chat');
});

Route::get('/chat/{conversation}', function (\App\Models\Conversation $conversation) {
    return view('conversation', ['conversation' => $conversation]);
});

Route::get('/ping/{text?}', function (string $text = 'ping') {
    broadcast(new \App\Events\TestPing($text));

    return ['sent' => $text];
});
