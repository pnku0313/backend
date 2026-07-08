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
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
			$table->unsignedBigInteger('user_id')->default(0);
			$table->string('first_name')->nullable();
			$table->string('last_name')->nullable();
			$table->string('email')->nullable();
			$table->integer('post_code')->default(0);
			$table->string('address', 100)->default('0');
            $table->string('suburb', 100)->default('0');
            $table->unsignedBigInteger('country_id')->nullable();
			$table->unsignedBigInteger('state_id')->nullable();
			$table->unsignedBigInteger('city_id')->nullable();
            $table->string('phone', 50)->default('0');
			$table->enum('status', ['active', 'inactive'])->default('active');

            $table->timestamps();
			$table->softDeletes(); // optional

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
