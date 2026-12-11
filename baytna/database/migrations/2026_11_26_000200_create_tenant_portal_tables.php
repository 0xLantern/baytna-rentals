<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->string('invite_token', 64)->nullable()->index(); // sha256 of the emailed token
            $table->timestamp('invite_expires_at')->nullable();
            $table->timestamp('portal_activated_at')->nullable();
            $table->string('locale', 5)->nullable();
        });

        Schema::create('payment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rent_payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('paid_on');
            $table->string('method'); // transfer, cheque, cash, card
            $table->string('reference')->nullable();
            $table->string('file_path');
            $table->string('status')->default('pending'); // pending, approved, rejected
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('maintenance_requests', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->json('photos')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tenant_id');
            $table->dropColumn('photos');
        });
        Schema::dropIfExists('payment_submissions');
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['password', 'remember_token', 'invite_token', 'invite_expires_at', 'portal_activated_at', 'locale']);
        });
    }
};
