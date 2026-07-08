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
        Schema::create('cart_items', function (Blueprint $table) {
			$table->id();
			$table->unsignedBigInteger('cart_id');
			$table->unsignedBigInteger('product_id');
			$table->unsignedBigInteger('color_id');
			$table->unsignedBigInteger('size_id')->nullable();
			$table->integer('quantity')->default(1);
			$table->decimal('price', 10, 2)->default(0.00);
			$table->decimal('total', 10, 2)->default(0.00);
			$table->timestamps();

			$table->foreign('cart_id')->references('id')->on('carts')->onDelete('cascade');
			$table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
			$table->foreign('color_id')->references('id')->on('product_colors')->onDelete('cascade');
			$table->foreign('size_id')->references('id')->on('product_sizes')->onDelete('set null');
		});


    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cart_items');
    }
};
