<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            // The landlord's own Stripe account (Connect, Standard). Rent goes straight to it.
            $table->string('stripe_account_id')->nullable()->unique();
            $table->boolean('stripe_charges_enabled')->default(false);
            $table->decimal('card_surcharge_percent', 5, 2)->default(3.00);
        });

        Schema::create('card_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rent_payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('stripe_session_id')->unique();
            $table->string('stripe_payment_intent')->nullable();
            $table->decimal('amount', 12, 2);     // rent incl. VAT
            $table->decimal('surcharge', 12, 2);  // card fee paid by the tenant
            $table->string('status')->default('open'); // open, paid, expired
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_payments');
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropUnique(['stripe_account_id']);
            $table->dropColumn(['stripe_account_id', 'stripe_charges_enabled', 'card_surcharge_percent']);
        });
    }
};
