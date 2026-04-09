<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPaymentIdToOrdersTable extends Migration
{
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
            // Add payment_id column
            $table->string('payment_id')->nullable()->after('payment_status');

            // Also add transaction_id column if you'll need it later
            $table->string('transaction_id')->nullable()->after('payment_id');
        });
    }

    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['payment_id', 'transaction_id']);
        });
    }
}
