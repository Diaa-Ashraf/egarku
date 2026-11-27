<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ads', function (Blueprint $table): void {
            if (! Schema::hasColumn('ads', 'is_verified_listing')) {
                $table->boolean('is_verified_listing')->default(false)->after('ownership_verified');
            }
            if (! Schema::hasColumn('ads', 'verified_listing_at')) {
                $table->timestamp('verified_listing_at')->nullable()->after('is_verified_listing');
            }
            if (! Schema::hasColumn('ads', 'last_availability_confirmed_at')) {
                $table->timestamp('last_availability_confirmed_at')->nullable()->after('availability_updated_at');
            }
            if (! Schema::hasColumn('ads', 'availability_prompted_at')) {
                $table->timestamp('availability_prompted_at')->nullable()->after('last_availability_confirmed_at');
            }
            if (! Schema::hasColumn('ads', 'auto_hidden_at')) {
                $table->timestamp('auto_hidden_at')->nullable()->after('availability_prompted_at');
            }

            $table->index(
                ['status', 'last_availability_confirmed_at', 'availability_prompted_at'],
                'idx_ads_freshness'
            );
            $table->index(
                ['status', 'is_verified_listing'],
                'idx_ads_verified_listing'
            );
        });

        DB::table('ads')
            ->whereNull('last_availability_confirmed_at')
            ->update([
                'last_availability_confirmed_at' => DB::raw('COALESCE(availability_updated_at, updated_at, created_at)'),
            ]);

        Schema::table('vendor_profiles', function (Blueprint $table): void {
            if (! Schema::hasColumn('vendor_profiles', 'avg_response_minutes')) {
                $table->unsignedInteger('avg_response_minutes')->nullable()->after('reviews_count');
            }
            if (! Schema::hasColumn('vendor_profiles', 'response_rate')) {
                $table->unsignedTinyInteger('response_rate')->default(0)->after('avg_response_minutes');
            }
        });

        Schema::table('contact_logs', function (Blueprint $table): void {
            if (! Schema::hasColumn('contact_logs', 'first_responded_at')) {
                $table->timestamp('first_responded_at')->nullable()->after('next_follow_up_at');
            }

            $table->index(['ad_id', 'first_responded_at'], 'idx_cl_ad_responded');
        });

        Schema::table('reviews', function (Blueprint $table): void {
            if (! Schema::hasColumn('reviews', 'is_verified_interaction')) {
                $table->boolean('is_verified_interaction')->default(false)->after('is_verified_deal');
            }
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            if (Schema::hasColumn('reviews', 'is_verified_interaction')) {
                $table->dropColumn('is_verified_interaction');
            }
        });

        Schema::table('contact_logs', function (Blueprint $table): void {
            $table->dropIndex('idx_cl_ad_responded');
            if (Schema::hasColumn('contact_logs', 'first_responded_at')) {
                $table->dropColumn('first_responded_at');
            }
        });

        Schema::table('vendor_profiles', function (Blueprint $table): void {
            foreach (['response_rate', 'avg_response_minutes'] as $column) {
                if (Schema::hasColumn('vendor_profiles', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('ads', function (Blueprint $table): void {
            $table->dropIndex('idx_ads_freshness');
            $table->dropIndex('idx_ads_verified_listing');
            foreach ([
                'auto_hidden_at',
                'availability_prompted_at',
                'last_availability_confirmed_at',
                'verified_listing_at',
                'is_verified_listing',
            ] as $column) {
                if (Schema::hasColumn('ads', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
