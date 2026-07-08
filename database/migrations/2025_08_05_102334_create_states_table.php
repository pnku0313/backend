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
       Schema::create('states', function (Blueprint $table) {
			$table->id(); // Auto-incrementing primary key
			$table->string('name', 30); // State name
			$table->unsignedBigInteger('country_id')->default(1); // Foreign key to countries table

			$table->timestamps();

			// Foreign key constraint (optional but recommended)
			$table->foreign('country_id')->references('id')->on('countries')->onDelete('cascade');
		});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('states');
    }
};
