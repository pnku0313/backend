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
        Schema::create('product_wishlists', function (Blueprint $table) {
		$table->id();

		$table->unsignedBigInteger('user_id');
		$table->unsignedBigInteger('product_id');
		$table->unsignedBigInteger('product_variant_id')->nullable(); // Optional variant

		$table->timestamps();

		// Unique constraint to prevent duplicate wishlists for same product by the same user
		$table->unique(['user_id', 'product_id', 'product_variant_id']);

		// Foreign keys
		$table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
		$table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
		$table->foreign('product_variant_id')->references('id')->on('product_variants')->onDelete('set null');
	});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_wishlists');
    }
};
