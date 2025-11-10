<?php

namespace App\Http\Controllers;

use App\Models\ReceivedWebhook;
use App\Models\UserSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    protected $webhookSecret;

    public function __construct()
    {
        $this->webhookSecret = config('app.webhook_secret');
    }

    /**
     * 🎯 CALLBACK : Recevoir le webhook de paiement
     */
    public function handlePaymentWebhook(Request $request)
    {
        Log::info('📥 Webhook reçu', ['payload' => $request->all()]);

        // Récupérer la signature
        $receivedSignature = $request->header('X-Webhook-Signature');
        $payload = $request->all();

        // ✅ ÉTAPE 1 : Vérifier la signature
        $isVerified = $this->verifySignature($payload, $receivedSignature);

        // Enregistrer le webhook reçu
        $webhook = ReceivedWebhook::create([
            'event' => $payload['event'] ?? 'unknown',
            'transaction_id' => $payload['transaction_id'] ?? 'N/A',
            'payload' => $payload,
            'signature' => $receivedSignature,
            'verified' => $isVerified,
            'processed' => false,
            'received_at' => now(),
        ]);

        // Si la signature est invalide, rejeter
        if (!$isVerified) {
            Log::warning('⚠️ Signature invalide', [
                'transaction_id' => $payload['transaction_id'] ?? 'N/A'
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Signature invalide'
            ], 401);
        }

        // ✅ ÉTAPE 2 : Traiter le paiement
        if ($payload['event'] === 'payment.completed') {
            $this->processPaymentCompleted($payload, $webhook);
        }

        return response()->json([
            'success' => true,
            'message' => 'Webhook traité avec succès'
        ], 200);
    }

    /**
     * Vérifier la signature HMAC
     */
    protected function verifySignature(array $payload, ?string $signature): bool
    {
        if (!$signature) {
            return false;
        }

        $expectedSignature = hash_hmac(
            'sha256',
            json_encode($payload),
            $this->webhookSecret
        );

        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Traiter un paiement complété
     */
    protected function processPaymentCompleted(array $data, ReceivedWebhook $webhook)
    {
        Log::info('💰 Traitement du paiement', [
            'transaction_id' => $data['transaction_id']
        ]);

        // Vérifier si déjà traité (idempotence)
        $existingSubscription = UserSubscription::where('transaction_id', $data['transaction_id'])
            ->first();

        if ($existingSubscription) {
            Log::info('ℹ️ Paiement déjà traité', [
                'transaction_id' => $data['transaction_id']
            ]);

            $webhook->update(['processed' => true]);
            return;
        }

        // Créer/activer l'abonnement utilisateur
        $subscription = UserSubscription::create([
            'user_id' => $data['user_id'],
            'user_email' => $data['user_email'],
            'user_name' => $data['user_name'],
            'transaction_id' => $data['transaction_id'],
            'amount_paid' => $data['amount'],
            'currency' => $data['currency'],
            'status' => 'active',
            'activated_at' => now(),
            'expires_at' => now()->addDays(30), // Abonnement 30 jours
        ]);

        $webhook->update(['processed' => true]);

        Log::info('✅ Abonnement activé', [
            'user_id' => $subscription->user_id,
            'transaction_id' => $subscription->transaction_id,
            'expires_at' => $subscription->expires_at
        ]);
    }

    /**
     * Liste des webhooks reçus
     */
    public function index()
    {
        $webhooks = ReceivedWebhook::latest()
            ->take(50)
            ->get();

        return response()->json($webhooks);
    }

    /**
     * Liste des abonnements activés
     */
    public function subscriptions()
    {
        $subscriptions = UserSubscription::latest()->get();

        return response()->json($subscriptions);
    }
}