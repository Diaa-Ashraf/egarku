<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usage_events', function (Blueprint $table): void {
            $table->id();
            $table->string('event_type', 40);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ad_id')->nullable()->constrained('ads')->nullOnDelete();
            $table->foreignId('vendor_profile_id')->nullable()->constrained('vendor_profiles')->nullOnDelete();
            $table->foreignId('marketplace_id')->nullable()->constrained('marketplaces')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
            $table->json('meta')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['event_type', 'created_at'], 'idx_ue_type_date');
            $table->index(['area_id', 'event_type', 'created_at'], 'idx_ue_area_type_date');
            $table->index(['marketplace_id', 'event_type', 'created_at'], 'idx_ue_mp_type_date');
            $table->index(['ad_id', 'event_type', 'created_at'], 'idx_ue_ad_type_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usage_events');
    }
};
