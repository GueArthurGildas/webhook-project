<?php

use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// 🎯 CALLBACK : Recevoir le webhook (endpoint public)
Route::post('/webhook/payment', [WebhookController::class, 'handlePaymentWebhook']);

// 📋 Consulter les webhooks reçus
Route::get('/webhooks', [WebhookController::class, 'index']);

// 👥 Consulter les abonnements activés
Route::get('/subscriptions', [WebhookController::class, 'subscriptions']);