<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\WebhookLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebhookService
{
    /**
     * Envoie un webhook au backend
     */
    public function sendPaymentNotification(Payment $payment)
    {
        $webhookUrl = config('app.backend_webhook_url');
        $secret = config('app.webhook_secret');

        // Préparer le payload
        $payload = [
            'event' => 'payment.completed',
            'transaction_id' => $payment->transaction_id,
            'user_id' => $payment->user_id,
            'user_email' => $payment->user_email,
            'user_name' => $payment->user_name,
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'status' => $payment->status,
            'timestamp' => now()->toIso8601String(),
        ];

        // Générer la signature HMAC
        $signature = hash_hmac('sha256', json_encode($payload), $secret);

        Log::info('📤 Envoi webhook', [
            'url' => $webhookUrl,
            'transaction_id' => $payment->transaction_id
        ]);

        try {
            // Envoyer le webhook
            $response = Http::timeout(10)
                ->withHeaders([
                    'X-Webhook-Signature' => $signature,
                    'X-Webhook-Event' => 'payment.completed',
                ])
                ->post($webhookUrl, $payload);

            // Logger le webhook
            WebhookLog::create([
                'payment_id' => $payment->id,
                'url' => $webhookUrl,
                'payload' => $payload,
                'http_status' => $response->status(),
                'response' => $response->body(),
                'sent_at' => now(),
            ]);

            Log::info('✅ Webhook envoyé avec succès', [
                'status' => $response->status(),
                'transaction_id' => $payment->transaction_id
            ]);

            return [
                'success' => true,
                'status' => $response->status(),
                'response' => $response->json()
            ];

        } catch (\Exception $e) {
            Log::error('❌ Erreur webhook', [
                'error' => $e->getMessage(),
                'transaction_id' => $payment->transaction_id
            ]);

            // Logger l'échec
            WebhookLog::create([
                'payment_id' => $payment->id,
                'url' => $webhookUrl,
                'payload' => $payload,
                'http_status' => 0,
                'response' => $e->getMessage(),
                'sent_at' => now(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}