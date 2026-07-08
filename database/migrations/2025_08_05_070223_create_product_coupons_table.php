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
       Schema::create('product_coupons', function (Blueprint $table) {
		$table->id();

		$table->string('coupon_name', 100)->nullable();
		$table->string('coupon_code', 100)->nullable();
		$table->float('discount_value', 10, 2)->nullable();
		$table->string('discount_type', 100)->nullable(); // e.g., "percentage" or "fixed"
		$table->date('date_from')->nullable();
		$table->date('date_to')->nullable();
			$table->string('no_uses_allowed', 100)->nullable(); // max allowed uses per coupon
			$table->string('no_of_uses', 100)->nullable(); // current number of uses
			$table->string('coupon_type', 100)->nullable(); // e.g., "product", "cart"
			$table->float('min_amount', 10, 2)->nullable(); // min cart value required to apply coupon

			$table->timestamps();
		});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_coupons');
    }
};
