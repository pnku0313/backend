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
        Schema::create('home_sliders', function (Blueprint $table) {
            $table->id();
			$table->string('background_image', 255)->nullable();
			$table->string('top_brands', 255)->nullable();
			$table->string('best_price', 255)->nullable();
			$table->mediumText('tyre_heading')->nullable();
			$table->mediumText('off')->nullable();
			$table->boolean('is_active')->nullable();
			$table->string('target_url', 250)->nullable();
			$table->string('button_name', 100)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('home_sliders');
    }
};
