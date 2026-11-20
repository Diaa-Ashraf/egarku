<?php

declare(strict_types=1);

use App\Enums\DepositEscrowStatus;
use App\Enums\GuaranteedRentStatus;
use App\Enums\LeaseTransferStatus;
use App\Enums\ManagedPropertyStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_contracts', function (Blueprint $table): void {
            $table->unsignedBigInteger('tenant_id')->nullable()->change();
        });

        Schema::create('guaranteed_rent_enquiries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('ad_id')->nullable()->constrained('ads')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
            $table->string('property_address', 255);
            $table->decimal('expected_market_rent', 12, 2);
            $table->decimal('guaranteed_offer_rent', 12, 2)->nullable();
            $table->decimal('management_fee_pct', 5, 2)->default(10.00);
            $table->unsignedTinyInteger('contract_months')->default(12);
            $table->string('status', 30)->default(GuaranteedRentStatus::Submitted->value);
            $table->text('admin_notes')->nullable();
            $table->foreignId('contract_id')->nullable()->constrained('rental_contracts')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('lease_transfer_listings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('ad_id')->nullable()->constrained('ads')->nullOnDelete();
            $table->foreignId('original_contract_id')->nullable()->constrained('rental_contracts')->nullOnDelete();
            $table->string('title', 180);
            $table->decimal('monthly_rent', 12, 2);
            $table->unsignedTinyInteger('remaining_months');
            $table->decimal('deposit_to_transfer', 12, 2)->default(0);
            $table->decimal('seller_fee_amount', 12, 2)->default(0);
            $table->foreignId('buyer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('new_contract_id')->nullable()->constrained('rental_contracts')->nullOnDelete();
            $table->timestamp('landlord_approved_at')->nullable();
            $table->string('status', 35)->default(LeaseTransferStatus::Listed->value);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'remaining_months']);
        });

        Schema::create('deposit_escrows', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('contract_id')->constrained('rental_contracts')->cascadeOnDelete();
            $table->foreignId('landlord_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('deposit_amount', 12, 2);
            $table->decimal('protection_fee_amount', 12, 2)->default(0);
            $table->decimal('held_amount', 12, 2)->default(0);
            $table->decimal('released_to_tenant_amount', 12, 2)->default(0);
            $table->decimal('deducted_for_landlord_amount', 12, 2)->default(0);
            $table->json('checkin_photos')->nullable();
            $table->json('checkout_photos')->nullable();
            $table->text('dispute_reason')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->string('status', 30)->default(DepositEscrowStatus::PendingFunding->value);
            $table->timestamp('funded_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['contract_id', 'status']);
        });

        Schema::create('managed_properties', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('ad_id')->nullable()->constrained('ads')->nullOnDelete();
            $table->string('property_title', 180);
            $table->decimal('nightly_rate', 10, 2)->nullable();
            $table->decimal('monthly_target_revenue', 12, 2)->nullable();
            $table->decimal('commission_pct', 5, 2)->default(20.00);
            $table->decimal('gross_revenue_to_date', 12, 2)->default(0);
            $table->decimal('expenses_to_date', 12, 2)->default(0);
            $table->decimal('owner_net_payout_to_date', 12, 2)->default(0);
            $table->string('status', 30)->default(ManagedPropertyStatus::Onboarding->value);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['owner_user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('managed_properties');
        Schema::dropIfExists('deposit_escrows');
        Schema::dropIfExists('lease_transfer_listings');
        Schema::dropIfExists('guaranteed_rent_enquiries');
    }
};
