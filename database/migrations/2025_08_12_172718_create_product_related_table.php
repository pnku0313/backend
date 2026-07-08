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
          Schema::create('product_related', function (Blueprint $table) {
			$table->unsignedBigInteger('product_id')->nullable();
			$table->unsignedBigInteger('product_related_id')->nullable();

			$table->foreign('product_id')
				  ->references('id')
				  ->on('products')
				  ->onDelete('cascade');

			$table->foreign('product_related_id')
				  ->references('id')
				  ->on('products')
				  ->onDelete('cascade');

			$table->index(['product_id', 'product_related_id']);
		});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_related');
    }
};
