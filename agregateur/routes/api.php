<?php

use App\Http\Controllers\PaymentController;
use App\Http\Controllers\api\users\UserController;
use Illuminate\Support\Facades\Route;

// 💳 Traiter un paiement (envoie le webhook automatiquement)
Route::post('/payments', [PaymentController::class, 'processPayment']);

// 📋 Voir tous les paiements
Route::get('/payments', [PaymentController::class, 'index']);

// 📊 Voir les logs des webhooks envoyés
Route::get('/webhooks/logs', [PaymentController::class, 'webhookLogs']);






/** pour mes tests de vue js  */

Route::apiResource('users', UserController::class);
