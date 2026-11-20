<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ads', function (Blueprint $table): void {
            if (! Schema::hasColumn('ads', 'share_slug')) {
                $table->string('share_slug', 64)->nullable()->unique()->after('title');
            }
            if (! Schema::hasColumn('ads', 'availability_status')) {
                $table->string('availability_status', 20)->default('available')->after('status');
            }
            if (! Schema::hasColumn('ads', 'availability_updated_at')) {
                $table->timestamp('availability_updated_at')->nullable()->after('availability_status');
            }
            if (! Schema::hasColumn('ads', 'property_type')) {
                $table->string('property_type', 30)->nullable()->after('category_id');
            }
            if (! Schema::hasColumn('ads', 'bedrooms_count')) {
                $table->unsignedTinyInteger('bedrooms_count')->nullable()->after('property_type');
            }
            if (! Schema::hasColumn('ads', 'bathrooms_count')) {
                $table->unsignedTinyInteger('bathrooms_count')->nullable()->after('bedrooms_count');
            }
            if (! Schema::hasColumn('ads', 'area_sqm')) {
                $table->unsignedSmallInteger('area_sqm')->nullable()->after('bathrooms_count');
            }
            if (! Schema::hasColumn('ads', 'finishing_type')) {
                $table->string('finishing_type', 30)->nullable()->after('area_sqm');
            }
            if (! Schema::hasColumn('ads', 'is_furnished')) {
                $table->boolean('is_furnished')->default(false)->after('finishing_type');
            }
            if (! Schema::hasColumn('ads', 'min_rental_months')) {
                $table->unsignedTinyInteger('min_rental_months')->nullable()->after('is_furnished');
            }
            if (! Schema::hasColumn('ads', 'pets_allowed')) {
                $table->boolean('pets_allowed')->default(false)->after('is_for_students');
            }
            if (! Schema::hasColumn('ads', 'has_parking')) {
                $table->boolean('has_parking')->default(false)->after('pets_allowed');
            }
            if (! Schema::hasColumn('ads', 'ownership_verified')) {
                $table->boolean('ownership_verified')->default(false)->after('has_parking');
            }
            if (! Schema::hasColumn('ads', 'is_b2b_ready')) {
                $table->boolean('is_b2b_ready')->default(false)->after('ownership_verified');
            }
            if (! Schema::hasColumn('ads', 'weekly_price')) {
                $table->decimal('weekly_price', 10, 2)->nullable()->after('price');
            }
            if (! Schema::hasColumn('ads', 'is_flagged')) {
                $table->boolean('is_flagged')->default(false)->after('is_b2b_ready');
            }

            $table->index(
                ['marketplace_id', 'status', 'availability_status', 'area_id', 'price'],
                'idx_ads_smart_filter'
            );
            $table->index(
                ['property_type', 'bedrooms_count', 'finishing_type', 'is_furnished', 'available_from'],
                'idx_ads_matching_specs'
            );
            $table->index(
                ['pets_allowed', 'has_parking', 'ownership_verified', 'is_b2b_ready'],
                'idx_ads_flags'
            );
        });
    }

    public function down(): void
    {
        Schema::table('ads', function (Blueprint $table): void {
            $table->dropIndex('idx_ads_smart_filter');
            $table->dropIndex('idx_ads_matching_specs');
            $table->dropIndex('idx_ads_flags');

            if (Schema::hasColumn('ads', 'share_slug')) {
                $table->dropUnique(['share_slug']);
            }

            $columns = array_values(array_filter([
                'share_slug',
                'availability_status',
                'availability_updated_at',
                'property_type',
                'bedrooms_count',
                'bathrooms_count',
                'area_sqm',
                'finishing_type',
                'is_furnished',
                'min_rental_months',
                'pets_allowed',
                'has_parking',
                'ownership_verified',
                'is_b2b_ready',
                'weekly_price',
                'is_flagged',
            ], fn (string $col): bool => Schema::hasColumn('ads', $col)));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
