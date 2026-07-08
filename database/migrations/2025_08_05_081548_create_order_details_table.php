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
        Schema::create('order_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('product_id');
			$table->unsignedBigInteger('variant_id')->nullable();
			$table->json('variant_details')->nullable();
            $table->string('payment_id', 100);
            $table->double('price', 8, 2)->nullable();
            $table->float('sub_total', 10, 2);
            $table->double('tax', 8, 2)->default(0.00);
            $table->double('shipping_cost', 8, 2)->default(0.00);
            $table->integer('quantity')->nullable();
            $table->string('payment_status', 10)->default('unpaid');
            $table->string('transaction_id', 100)->nullable();
            $table->string('customer_id', 100)->nullable();
            $table->string('payment_type', 255)->nullable();
            $table->enum('delivery_status', ['Pending', 'Dispatched', 'Processed', 'Shipped', 'Delivered', 'Cancelled'])->default('Pending');
            $table->string('billing_address', 255)->nullable();
            $table->string('status', 100);
            $table->unsignedBigInteger('created');
            $table->string('card_expire', 100)->nullable();
            $table->string('card_name', 100)->nullable();
            $table->string('card_email', 100)->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_details');
    }
};
