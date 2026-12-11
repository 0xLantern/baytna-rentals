<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->timestamp('trial_ends_at')->nullable();
            $table->string('plan')->nullable();
            $table->string('stripe_customer_id')->nullable();
            $table->string('stripe_subscription_id')->nullable()->unique();
            $table->string('subscription_status')->nullable(); // Stripe's: active, past_due, canceled...
        });

        // Accounts that already exist start their trial now.
        DB::table('accounts')->update(['trial_ends_at' => now()->addDays(config('plans.trial_days'))]);
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropUnique(['stripe_subscription_id']);
            $table->dropColumn(['trial_ends_at', 'plan', 'stripe_customer_id', 'stripe_subscription_id', 'subscription_status']);
        });
    }
};
