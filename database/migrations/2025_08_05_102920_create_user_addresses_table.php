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
        Schema::create('user_addresses', function (Blueprint $table) {
		$table->id();
		$table->unsignedBigInteger('user_id');
		$table->string('street');
		$table->string('apartment_suite', 100)->nullable();
		$table->string('zipcode');
		$table->unsignedBigInteger('country_id')->nullable();
		$table->unsignedBigInteger('state_id')->nullable();
		$table->unsignedBigInteger('city_id')->nullable();
		$table->tinyInteger('status')->default(0);
		$table->timestamps();

		// Optional foreign keys
		$table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
		$table->foreign('country_id')->references('id')->on('countries')->nullOnDelete();
		$table->foreign('state_id')->references('id')->on('states')->nullOnDelete();
		$table->foreign('city_id')->references('id')->on('cities')->nullOnDelete();
	});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_addresses');
    }
};
