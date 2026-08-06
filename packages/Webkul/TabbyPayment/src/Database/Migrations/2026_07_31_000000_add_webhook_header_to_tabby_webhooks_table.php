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
        Schema::table('tabby_webhooks', function (Blueprint $table) {

            if (! Schema::hasColumn('tabby_webhooks', 'header_title')) {
                $table->string('header_title')->nullable()->after('webhook_id');
            }

            if (! Schema::hasColumn('tabby_webhooks', 'header_value')) {
                $table->string('header_value')->nullable()->after('header_title');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tabby_webhooks', function (Blueprint $table) {
            if (Schema::hasColumn('tabby_webhooks', 'header_value')) {
                $table->dropColumn('header_value');
            }

            if (Schema::hasColumn('tabby_webhooks', 'header_title')) {
                $table->dropColumn('header_title');
            }
        });
    }
};
