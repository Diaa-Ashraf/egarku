<?php

declare(strict_types=1);

use App\Enums\CorporateAccountStatus;
use App\Enums\CorporateBillingCycle;
use App\Enums\CorporateInvoiceStatus;
use App\Enums\CorporateRequestStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('corporate_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('company_name', 180);
            $table->string('commercial_register', 80)->nullable();
            $table->string('tax_number', 80)->nullable();
            $table->string('industry', 120)->nullable();
            $table->string('contact_person', 120);
            $table->string('contact_phone', 30);
            $table->string('contact_email', 160);
            $table->string('billing_email', 160)->nullable();
            $table->string('billing_address', 255)->nullable();
            $table->unsignedTinyInteger('payment_terms_days')->default(15);
            $table->decimal('credit_limit', 12, 2)->default(0);
            $table->string('status', 30)->default(CorporateAccountStatus::PendingVerification->value);
            $table->timestamp('verified_at')->nullable();
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->timestamps();

            $table->index(['owner_user_id', 'status']);
        });

        Schema::create('corporate_housing_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('corporate_account_id')->constrained('corporate_accounts')->cascadeOnDelete();
            $table->string('request_number', 30)->unique();
            $table->string('title', 180);
            $table->string('purpose', 40)->default('employee_housing');
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
            $table->unsignedSmallInteger('units_needed')->default(1);
            $table->unsignedSmallInteger('occupants_count')->default(1);
            $table->string('billing_cycle', 20)->default(CorporateBillingCycle::Monthly->value);
            $table->unsignedSmallInteger('duration_weeks')->nullable();
            $table->unsignedSmallInteger('duration_months')->nullable();
            $table->date('move_in_date');
            $table->decimal('budget_per_unit', 12, 2)->nullable();
            $table->boolean('furnished_required')->default(true);
            $table->text('notes')->nullable();
            $table->string('status', 30)->default(CorporateRequestStatus::Submitted->value);
            $table->timestamps();

            $table->index(['corporate_account_id', 'status']);
        });

        Schema::create('corporate_unit_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('corporate_account_id')->constrained('corporate_accounts')->cascadeOnDelete();
            $table->foreignId('housing_request_id')->nullable()->constrained('corporate_housing_requests')->nullOnDelete();
            $table->foreignId('ad_id')->constrained('ads')->cascadeOnDelete();
            $table->foreignId('contract_id')->nullable()->constrained('rental_contracts')->nullOnDelete();
            $table->string('occupant_name', 120)->nullable();
            $table->string('occupant_phone', 30)->nullable();
            $table->string('billing_cycle', 20)->default(CorporateBillingCycle::Monthly->value);
            $table->decimal('rate_amount', 12, 2);
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 30)->default('active');
            $table->timestamps();

            $table->index(['corporate_account_id', 'status']);
        });

        Schema::create('corporate_invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('corporate_account_id')->constrained('corporate_accounts')->cascadeOnDelete();
            $table->string('invoice_number', 30)->unique();
            $table->date('billing_period_start');
            $table->date('billing_period_end');
            $table->date('due_date');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->string('status', 30)->default(CorporateInvoiceStatus::Issued->value);
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['corporate_account_id', 'status']);
        });

        Schema::create('corporate_invoice_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('corporate_invoice_id')->constrained('corporate_invoices')->cascadeOnDelete();
            $table->foreignId('allocation_id')->nullable()->constrained('corporate_unit_allocations')->nullOnDelete();
            $table->foreignId('contract_id')->nullable()->constrained('rental_contracts')->nullOnDelete();
            $table->string('description', 255);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('line_total', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('corporate_invoice_items');
        Schema::dropIfExists('corporate_invoices');
        Schema::dropIfExists('corporate_unit_allocations');
        Schema::dropIfExists('corporate_housing_requests');
        Schema::dropIfExists('corporate_accounts');
    }
};
