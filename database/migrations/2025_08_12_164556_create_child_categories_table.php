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
        Schema::create('child_categories', function (Blueprint $table) {
			$table->id();
			
			// Link to main product category
			$table->unsignedBigInteger('product_category_id')->nullable();
			$table->foreign('product_category_id')
				->references('id')
				->on('product_categories')
				->onDelete('set null');

			// Link to subcategory
			$table->unsignedBigInteger('product_subcategory_id')->nullable();
			$table->foreign('product_subcategory_id')
				->references('id')
				->on('product_sub_categories')
				->onDelete('set null');

			// Details
			$table->string('name')->nullable();
			$table->longText('description')->nullable();
			$table->string('slug')->nullable();

			$table->timestamps();
		});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('child_categories');
    }
};
