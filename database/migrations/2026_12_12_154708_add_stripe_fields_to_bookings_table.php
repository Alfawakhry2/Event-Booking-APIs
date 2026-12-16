<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->uuid('stripe_checkout_key')->nullable()->unique();
            $table->dateTime('stripe_checkout_started_at')->nullable();
            $table->string('stripe_session_id')->nullable()->unique();
            $table->string('stripe_payment_intent_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropUnique(['stripe_checkout_key']);
            $table->dropUnique(['stripe_session_id']);
            $table->dropColumn([
                'stripe_checkout_key',
                'stripe_checkout_started_at',
                'stripe_session_id',
                'stripe_payment_intent_id',
            ]);
        });
    }
};
