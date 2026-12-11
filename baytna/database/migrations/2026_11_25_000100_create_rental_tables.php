<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('trn')->nullable(); // UAE VAT tax registration number
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
        });

        Schema::create('account_user', function (Blueprint $table) {
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['account_id', 'user_id']);
        });

        Schema::create('owners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('emirates_id')->nullable();
            $table->decimal('commission_percent', 5, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('type');
            $table->string('community')->nullable();
            $table->string('emirate')->default('Dubai');
            $table->string('makani')->nullable();
            $table->string('dewa_premise')->nullable();
            $table->string('plot_number')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('units')->nullOnDelete();
            $table->string('kind'); // unit, room, partition, bed
            $table->string('code');
            $table->string('name')->nullable();
            $table->unsignedSmallInteger('capacity')->default(1);
            $table->decimal('annual_rent', 12, 2)->default(0);
            $table->string('status')->default('available');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('kind')->default('individual'); // individual, company
            $table->string('name');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->string('nationality')->nullable();
            $table->string('emirates_id')->nullable();
            $table->date('emirates_id_expiry')->nullable();
            $table->string('passport_number')->nullable();
            $table->string('trade_license')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('leases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained();
            $table->foreignId('tenant_id')->constrained();
            $table->string('number');
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('annual_rent', 12, 2);
            $table->unsignedTinyInteger('cheque_count')->default(1);
            $table->decimal('security_deposit', 12, 2)->default(0);
            $table->boolean('vat_applicable')->default(false);
            $table->string('ejari_number')->nullable();
            $table->string('status')->default('active'); // draft, active, ended
            $table->date('ended_on')->nullable();
            $table->string('end_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['account_id', 'number']);
        });

        Schema::create('rent_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lease_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('sequence');
            $table->date('due_date');
            $table->decimal('amount', 12, 2);
            $table->decimal('vat_amount', 12, 2)->default(0);
            $table->string('method')->default('cheque'); // cheque, transfer, cash, card
            $table->string('cheque_number')->nullable();
            $table->string('bank')->nullable();
            $table->string('status')->default('pending'); // pending, deposited, cleared, bounced, replaced, cancelled
            $table->date('paid_on')->nullable();
            $table->foreignId('replaced_by_id')->nullable()->constrained('rent_payments')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->string('category');
            $table->decimal('amount', 12, 2);
            $table->string('vendor')->nullable();
            $table->string('description');
            $table->timestamps();
        });

        Schema::create('maintenance_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('category')->default('other');
            $table->string('priority')->default('medium');
            $table->string('status')->default('open'); // open, in_progress, done
            $table->decimal('cost', 12, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['maintenance_requests', 'expenses', 'rent_payments', 'leases', 'tenants', 'units', 'properties', 'owners', 'account_user', 'accounts'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
