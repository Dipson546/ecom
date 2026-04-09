<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdatePaymentColumnsSizeInOrdersTable extends Migration
{
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
            // Increase column sizes
            $table->string('payment_method', 20)->default('cod')->change();
            $table->string('payment_status', 20)->default('pending')->change();
            $table->string('status', 20)->default('pending')->change();

            // Also ensure payment_id has enough size
            if (Schema::hasColumn('orders', 'payment_id')) {
                $table->string('payment_id', 100)->nullable()->change();
            }

            if (Schema::hasColumn('orders', 'transaction_id')) {
                $table->string('transaction_id', 100)->nullable()->change();
            }
        });
    }

    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            // You can optionally revert in down() method
            $table->string('payment_method', 1)->default('c')->change();
            $table->string('payment_status', 1)->default('p')->change();
            $table->string('status', 1)->default('p')->change();
        });
    }
}
