<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_daily_stats', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ad_id')->constrained()->cascadeOnDelete();
            $table->date('stat_date');
            $table->string('source', 30)->default('direct');
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('whatsapp_clicks')->default(0);
            $table->unsignedInteger('phone_clicks')->default(0);
            $table->unsignedInteger('inquiries_count')->default(0);
            $table->timestamps();

            $table->unique(['ad_id', 'stat_date', 'source'], 'uq_ad_daily_stats');
            $table->index(['ad_id', 'stat_date'], 'idx_ads_stats_date');
        });

        Schema::create('marketing_package_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_number', 40)->unique();
            $table->foreignId('ad_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('package_code', 40);
            $table->json('addons')->nullable();
            $table->string('pricing_model', 20)->default('upfront');
            $table->decimal('upfront_amount', 10, 2)->default(0);
            $table->decimal('success_fee_pct', 5, 2)->nullable();
            $table->string('status', 30)->default('pending_payment');
            $table->timestamp('sla_starts_at')->nullable();
            $table->timestamp('sla_deadline_at')->nullable();
            $table->foreignId('assigned_admin_id')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status'], 'idx_mpo_user_status');
            $table->index(['ad_id', 'status'], 'idx_mpo_ad_status');
            $table->index(['status', 'created_at'], 'idx_mpo_status_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_package_orders');
        Schema::dropIfExists('ad_daily_stats');
    }
};
