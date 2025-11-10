<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Webhooks reçus
        Schema::create('received_webhooks', function (Blueprint $table) {
            $table->id();
            $table->string('event'); // payment.completed
            $table->string('transaction_id')->unique();
            $table->json('payload');
            $table->string('signature');
            $table->boolean('verified')->default(false);
            $table->boolean('processed')->default(false);
            $table->timestamp('received_at');
            $table->timestamps();
        });

        // Souscriptions/Abonnements des utilisateurs
        Schema::create('user_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('user_email');
            $table->string('user_name');
            $table->string('transaction_id')->unique();
            $table->decimal('amount_paid', 10, 2);
            $table->string('currency');
            $table->enum('status', ['pending', 'active', 'expired'])->default('pending');
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('user_subscriptions');
        Schema::dropIfExists('received_webhooks');
    }
};