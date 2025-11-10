<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\WebhookService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public function __construct(
        protected WebhookService $webhookService
    ) {}

    /**
     * Simuler la réception d'un paiement
     */
    public function processPayment(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer',
            'user_email' => 'required|email',
            'user_name' => 'required|string',
            'amount' => 'required|numeric|min:100',
            'description' => 'nullable|string',
        ]);

        // Générer un ID de transaction unique
        $transactionId = 'TRX_' . strtoupper(Str::random(12));

        // Créer le paiement
        $payment = Payment::create([
            'transaction_id' => $transactionId,
            'user_id' => $validated['user_id'],
            'user_email' => $validated['user_email'],
            'user_name' => $validated['user_name'],
            'amount' => $validated['amount'],
            'currency' => 'XOF',
            'status' => 'completed',
            'description' => $validated['description'] ?? 'Paiement en ligne',
        ]);

        // ⚡ ENVOYER LE WEBHOOK AU BACKEND
        $webhookResult = $this->webhookService->sendPaymentNotification($payment);

        return response()->json([
            'success' => true,
            'message' => 'Paiement traité avec succès',
            'payment' => [
                'transaction_id' => $payment->transaction_id,
                'amount' => $payment->amount,
                'status' => $payment->status,
            ],
            'webhook_sent' => $webhookResult['success'],
        ], 201);
    }

    /**
     * Lister tous les paiements
     */
    public function index()
    {
        $payments = Payment::with('webhookLogs')
            ->latest()
            ->get();

        return response()->json($payments);
    }

    /**
     * Voir les logs des webhooks
     */
    public function webhookLogs()
    {
        $logs = \App\Models\WebhookLog::with('payment')
            ->latest()
            ->take(50)
            ->get();

        return response()->json($logs);
    }
}