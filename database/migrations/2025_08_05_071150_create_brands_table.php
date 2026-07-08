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
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
			$table->string('brand_name', 150)->nullable();
			$table->string('brand_description', 150)->nullable();
			$table->string('slug', 100)->nullable();
			$table->string('logo', 100)->nullable();
			$table->string('meta_title', 100)->nullable();
			$table->string('meta_description', 100)->nullable();
			$table->string('sort_order', 100)->nullable();

			$table->boolean('is_active')->nullable();      // tinyint(1)
			$table->tinyInteger('menu_status')->nullable(); // tinyint(4)

			$table->timestamps(); // includes created_at and updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('brands');
    }
};
