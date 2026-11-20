<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_match_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150)->nullable();
            $table->foreignId('marketplace_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $table->json('preferred_area_ids')->nullable();
            $table->decimal('budget_min', 10, 2)->nullable();
            $table->decimal('budget_max', 10, 2)->nullable();
            $table->string('price_unit', 20)->default('monthly');
            $table->unsignedTinyInteger('bedrooms_min')->nullable();
            $table->unsignedTinyInteger('bedrooms_max')->nullable();
            $table->json('property_types')->nullable();
            $table->json('finishing_types')->nullable();
            $table->boolean('is_furnished')->nullable();
            $table->date('move_in_date')->nullable();
            $table->unsignedTinyInteger('rental_duration_months')->nullable();
            $table->boolean('pets_required')->nullable();
            $table->boolean('parking_required')->nullable();
            $table->boolean('direct_owner_only')->default(false);
            $table->boolean('is_for_students')->default(false);
            $table->boolean('is_for_expats')->default(false);
            $table->unsignedTinyInteger('min_match_score')->default(75);
            $table->boolean('notify_instant')->default(true);
            $table->json('notify_channels')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_notified_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'is_active'], 'idx_tmp_user_active');
            $table->index(['city_id', 'is_active', 'notify_instant'], 'idx_tmp_city_notify');
            $table->index(['marketplace_id', 'is_active'], 'idx_tmp_mkt_active');
        });

        Schema::create('ad_match_invitations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ad_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('landlord_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('match_profile_id')->constrained('tenant_match_profiles')->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('match_score');
            $table->text('message')->nullable();
            $table->string('status', 20)->default('sent');
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->unique(['ad_id', 'match_profile_id'], 'uq_ad_match_invitation');
            $table->index(['tenant_id', 'status'], 'idx_ami_tenant_status');
            $table->index(['landlord_id', 'created_at'], 'idx_ami_landlord_created');
        });

        Schema::create('match_alert_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('match_profile_id')->constrained('tenant_match_profiles')->cascadeOnDelete();
            $table->foreignId('ad_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('match_score');
            $table->timestamp('notified_at');
            $table->timestamps();

            $table->unique(['match_profile_id', 'ad_id'], 'uq_match_alert_log');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_alert_logs');
        Schema::dropIfExists('ad_match_invitations');
        Schema::dropIfExists('tenant_match_profiles');
    }
};
