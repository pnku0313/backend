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
        Schema::create('product_variants', function (Blueprint $table) {
		$table->id();
		$table->unsignedBigInteger('product_id');
		$table->unsignedBigInteger('color_id');
		$table->unsignedBigInteger('size_id')->nullable();
		$table->integer('stock')->default(0);
		$table->string('sku')->nullable();
		$table->boolean('status')->default(true);
		$table->timestamps();
		$table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
		$table->foreign('color_id')->references('id')->on('product_colors')->onDelete('cascade');
			$table->foreign('size_id')->references('id')->on('product_sizes')->onDelete('set null');
			$table->unique(['product_id', 'color_id', 'size_id'], 'product_color_size_unique');
		});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
