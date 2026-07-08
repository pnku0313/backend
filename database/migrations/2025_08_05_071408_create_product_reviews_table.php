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
        Schema::create('product_reviews', function (Blueprint $table) {
			$table->id();
			$table->unsignedBigInteger('product_id')->nullable();
			$table->string('rating_value', 150)->nullable();
			$table->string('rating_title', 150)->nullable();
			$table->string('rating_desc', 250)->nullable();
			$table->unsignedBigInteger('user_id')->nullable();
			$table->boolean('is_active')->nullable();
			$table->timestamps();
			$table->foreign('product_id')->references('id')->on('products')->onDelete('set null');
			$table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
		});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_reviews');
    }
};
