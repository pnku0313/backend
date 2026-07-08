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
       Schema::create('countries', function (Blueprint $table) {
			$table->id();
			
			$table->string('sortname', 3);         // e.g., IN, US, GB
			$table->string('name', 150);           // e.g., India, United States
			$table->integer('phonecode');          // e.g., 91, 1

			$table->timestamps();
		});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('countries');
    }
};
