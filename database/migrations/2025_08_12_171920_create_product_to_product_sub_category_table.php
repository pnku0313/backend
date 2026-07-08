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
        Schema::create('product_to_product_sub_category', function (Blueprint $table) {
			$table->id();
			$table->unsignedBigInteger('product_id');
			$table->unsignedBigInteger('product_sub_category_id');
			$table->timestamps();

			$table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
			$table->foreign('product_sub_category_id')->references('id')->on('product_sub_categories')->onDelete('cascade');
		});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_to_product_sub_category');
    }
};
