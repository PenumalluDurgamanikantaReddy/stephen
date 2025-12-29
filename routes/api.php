<?php

use App\Http\Controllers\ChatbotController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/globalrize', [ChatbotController::class, 'globalrizeWebhook']);
Route::post('/webhooks/sendpulse', [ChatbotController::class, 'sendpulseWebhook']);
Route::post('/webhooks/n8n', [ChatbotController::class, 'n8nWebhook']);
Route::get('/export/conversations', [ChatbotController::class, 'exportConversations']);
Route::get('/messages', [ChatbotController::class, 'getMessages']);
