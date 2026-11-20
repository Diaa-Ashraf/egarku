<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            $table->index('reviewer_id');
        });

        Schema::table('reviews', function (Blueprint $table): void {
            $table->dropUnique(['reviewer_id', 'vendor_profile_id', 'ad_id']);
        });

        Schema::table('reviews', function (Blueprint $table): void {
            $table->unsignedBigInteger('vendor_profile_id')->nullable()->change();
            $table->foreignId('contract_id')->nullable()->after('ad_id')->constrained('rental_contracts')->nullOnDelete();
            $table->foreignId('reviewee_id')->nullable()->after('contract_id')->constrained('users')->nullOnDelete();
            $table->string('review_direction', 40)->nullable()->after('reviewee_id');
            $table->json('criteria_scores')->nullable()->after('comment');
            $table->boolean('is_verified_deal')->default(false)->after('criteria_scores');
            $table->timestamp('published_at')->nullable()->after('is_verified_deal');

            $table->unique(['contract_id', 'reviewer_id', 'review_direction'], 'reviews_contract_reviewer_direction_unique');
            $table->index(['reviewee_id', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            $table->dropUnique('reviews_contract_reviewer_direction_unique');
            $table->dropIndex(['reviewee_id', 'published_at']);
            $table->dropForeign(['contract_id']);
            $table->dropForeign(['reviewee_id']);
            $table->dropColumn([
                'contract_id',
                'reviewee_id',
                'review_direction',
                'criteria_scores',
                'is_verified_deal',
                'published_at',
            ]);
        });
    }
};
