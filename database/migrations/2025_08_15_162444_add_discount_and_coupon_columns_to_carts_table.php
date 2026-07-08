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
        Schema::table('carts', function (Blueprint $table) {
            $table->decimal('total_amount', 10, 2)->default(0)->after('status');
			$table->decimal('discount_amount', 10, 2)->default(0)->after('total_amount');
			$table->decimal('final_amount', 10, 2)->default(0)->after('discount_amount');
			$table->unsignedBigInteger('coupon_id')->nullable()->after('final_amount');
			$table->foreign('coupon_id')->references('id')->on('product_coupons')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
          Schema::table('carts', function (Blueprint $table) {
			$table->dropForeign(['coupon_id']);
			$table->dropColumn(['total_amount', 'discount_amount', 'final_amount', 'coupon_id']);
		});
    }
};
