<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('subscribers', function (Blueprint $table) {
          $table->id();

            $table->string('email')->unique();                 // Subscriber's email
            $table->string('name')->nullable();                // Optional name
            $table->enum('status', ['SUBSCRIBED', 'UNSUBSCRIBED'])->default('SUBSCRIBED');
            $table->timestamp('subscribed_at')->nullable();    // Time of subscription
            $table->timestamp('unsubscribed_at')->nullable();  // Time of unsubscription

            $table->ipAddress('ip_address')->nullable();       // Track source IP (optional)

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscribers');
    }
};
