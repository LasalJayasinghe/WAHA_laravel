<?php

use App\Http\Controllers\API\WebHookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::post('/webhook/messages', [WebHookController::class, 'getMessages']);
Route::post('/webhook/sendMessage', [WebHookController::class, 'sendMessage']);

