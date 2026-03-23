<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class TabbyWebhookTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tabby_webhooks', function (Blueprint $table) {
            $table->id();
            $table->string('code')->nullable();
            $table->string('url')->nullable();
            $table->string('webhook_id')->nullable();
            $table->integer('is_test')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tabby_webhooks');
    }
}
