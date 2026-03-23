<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class TabbyPaymentTxnColumnInCartTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('cart', function (Blueprint $table) {
            $table->string('tabby_payment_txn')->nullable()->after('channel_id');
            $table->boolean('tabby_payment')->default(0)->after('tabby_payment_txn');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cart', function (Blueprint $table) {
            $table->dropColumn('tabby_payment_txn');
            $table->dropColumn('tabby_payment');
        });
    }
}
