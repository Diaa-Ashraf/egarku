<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor_profiles', function (Blueprint $table): void {
            if (! Schema::hasColumn('vendor_profiles', 'advertiser_role')) {
                $table->string('advertiser_role', 20)->default('owner')->after('vendor_type');
            }
            if (! Schema::hasColumn('vendor_profiles', 'is_direct_owner_verified')) {
                $table->boolean('is_direct_owner_verified')->default(false)->after('is_verified');
            }
            if (! Schema::hasColumn('vendor_profiles', 'owner_verified_at')) {
                $table->timestamp('owner_verified_at')->nullable()->after('is_direct_owner_verified');
            }
            if (! Schema::hasColumn('vendor_profiles', 'verification_level')) {
                $table->string('verification_level', 20)->default('none')->after('verification_status');
            }

            $table->index(['advertiser_role', 'is_direct_owner_verified'], 'idx_vp_role_owner');
            $table->index(['is_verified', 'verification_level'], 'idx_vp_verified_level');
        });

        Schema::table('plans', function (Blueprint $table): void {
            if (! Schema::hasColumn('plans', 'slug')) {
                $table->string('slug', 64)->nullable()->unique()->after('name');
            }
            if (! Schema::hasColumn('plans', 'target_audience')) {
                $table->string('target_audience', 20)->default('all')->after('slug');
            }
            if (! Schema::hasColumn('plans', 'includes_verified_badge')) {
                $table->boolean('includes_verified_badge')->default(false)->after('has_support');
            }
            if (! Schema::hasColumn('plans', 'includes_owner_badge')) {
                $table->boolean('includes_owner_badge')->default(false)->after('includes_verified_badge');
            }
            if (! Schema::hasColumn('plans', 'matching_leads_limit')) {
                $table->integer('matching_leads_limit')->default(0)->after('includes_owner_badge');
            }
            if (! Schema::hasColumn('plans', 'has_single_player_pro')) {
                $table->boolean('has_single_player_pro')->default(false)->after('matching_leads_limit');
            }
            if (! Schema::hasColumn('plans', 'marketing_boost_credits')) {
                $table->integer('marketing_boost_credits')->default(0)->after('has_single_player_pro');
            }
            if (! Schema::hasColumn('plans', 'priority_matching_boost')) {
                $table->unsignedTinyInteger('priority_matching_boost')->default(0)->after('marketing_boost_credits');
            }
            if (! Schema::hasColumn('plans', 'features_json')) {
                $table->json('features_json')->nullable()->after('priority_matching_boost');
            }

            $table->index(['is_active', 'target_audience', 'sort_order'], 'idx_plans_active_audience');
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->dropIndex('idx_plans_active_audience');

            if (Schema::hasColumn('plans', 'slug')) {
                $table->dropUnique(['slug']);
            }

            $columns = array_values(array_filter([
                'slug',
                'target_audience',
                'includes_verified_badge',
                'includes_owner_badge',
                'matching_leads_limit',
                'has_single_player_pro',
                'marketing_boost_credits',
                'priority_matching_boost',
                'features_json',
            ], fn (string $col): bool => Schema::hasColumn('plans', $col)));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        Schema::table('vendor_profiles', function (Blueprint $table): void {
            $table->dropIndex('idx_vp_role_owner');
            $table->dropIndex('idx_vp_verified_level');

            $columns = array_values(array_filter([
                'advertiser_role',
                'is_direct_owner_verified',
                'owner_verified_at',
                'verification_level',
            ], fn (string $col): bool => Schema::hasColumn('vendor_profiles', $col)));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
