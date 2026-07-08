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
		   Schema::create('carts', function (Blueprint $table) {
				$table->id();
				$table->unsignedBigInteger('user_id')->nullable();
				$table->string('session_id')->nullable(); // for guest users
				$table->enum('status', ['active', 'completed', 'abandoned'])->default('active');
				$table->timestamps();
				$table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
			});
		Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
		Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('carts');
		Schema::enableForeignKeyConstraints();
    }
};
