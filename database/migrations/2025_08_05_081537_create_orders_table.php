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
         Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('user_address_id')->nullable();
            $table->string('order_code', 100);
            $table->longText('shipping_address')->nullable();
            $table->text('billing_address')->nullable();
            $table->text('user_address_detail');
            $table->string('transaction_id', 255)->nullable();
            $table->string('payment_type', 255);
            $table->decimal('total_amount', 10, 2);
            $table->date('order_date');
            $table->enum('order_status', ['pending', 'processing', 'shipped', 'delivered', 'cancelled'])->default('pending');
            $table->string('cancellation_reason', 100)->nullable();
            $table->string('payment_status', 100);
            $table->text('session_id');
            $table->timestamps();
            // Optional foreign keys (uncomment if needed)
             $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
             //$table->foreign('user_address_id')->references('id')->on('user_addresses')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
