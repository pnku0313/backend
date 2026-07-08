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
		Schema::disableForeignKeyConstraints();
        Schema::create('products', function (Blueprint $table) {
		$table->id();
		$table->string('name')->nullable();
		$table->string('slug')->nullable();
		$table->string('short_description', 500)->nullable();
		$table->longText('description')->nullable();
		$table->decimal('price', 10, 2)->nullable();
		$table->integer('stock')->nullable();
		$table->decimal('weight', 15, 8)->default(0);
		$table->decimal('length', 15, 8)->default(0);
		$table->decimal('width', 15, 8)->default(0);
		$table->decimal('height', 15, 8)->default(0);
		$table->tinyInteger('status')->default(0);
		$table->tinyInteger('new')->default(0);
		$table->tinyInteger('featured')->default(0);
		$table->tinyInteger('top_selling')->default(0);
		$table->tinyInteger('sale')->default(0);
		$table->unsignedInteger('viewed')->default(0);
		$table->float('average_rating', 10, 2)->default(0);
		$table->unsignedInteger('total_rating')->default(0);
		// New fields
		$table->string('video_url')->nullable();
		$table->string('meta_title')->nullable();
		$table->string('meta_description', 500)->nullable();
		$table->string('meta_keywords', 500)->nullable();
		$table->string('sku')->nullable();
		$table->string('hsn')->nullable();
		$table->decimal('cost_price', 10, 2)->nullable();
		$table->decimal('selling_price', 10, 2)->nullable();
		$table->decimal('discount', 10, 2)->nullable();
		$table->decimal('gst', 5, 2)->nullable();
		$table->unsignedBigInteger('season_id')->nullable();
		$table->unsignedBigInteger('fabric_id')->nullable();
		$table->unsignedBigInteger('brand_id')->nullable();
		$table->string('default_image')->nullable();
		$table->timestamps();
		Schema::enableForeignKeyConstraints();
	});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
		    Schema::disableForeignKeyConstraints();
			Schema::dropIfExists('products');
			Schema::enableForeignKeyConstraints();
    }
};
