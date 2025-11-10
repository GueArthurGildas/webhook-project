<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_id')->unique(); // ID unique du paiement
            $table->unsignedBigInteger('user_id'); // ID utilisateur
            $table->string('user_email');
            $table->string('user_name');
            $table->decimal('amount', 10, 2); // Montant
            $table->string('currency')->default('XOF'); // Devise
            $table->enum('status', ['pending', 'completed', 'failed'])->default('pending');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // Table pour logger les webhooks envoyés
        Schema::create('webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->onDelete('cascade');
            $table->string('url');
            $table->json('payload');
            $table->integer('http_status')->nullable();
            $table->text('response')->nullable();
            $table->timestamp('sent_at');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('webhook_logs');
        Schema::dropIfExists('payments');
    }
};