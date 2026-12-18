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
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'is_banned')) {
                $table->boolean('is_banned')->default(false)->after('city_id');
                $table->index('is_banned', 'idx_users_is_banned');
            }
            if (! Schema::hasColumn('users', 'banned_at')) {
                $table->timestamp('banned_at')->nullable()->after('is_banned');
            }
            if (! Schema::hasColumn('users', 'ban_reason')) {
                $table->string('ban_reason', 500)->nullable()->after('banned_at');
            }
        });

        Schema::table('ad_reports', function (Blueprint $table): void {
            if (! Schema::hasColumn('ad_reports', 'reported_user_id')) {
                $table->foreignId('reported_user_id')
                    ->nullable()
                    ->after('reporter_id')
                    ->constrained('users')
                    ->nullOnDelete();
                $table->index('reported_user_id', 'idx_ar_reported_user');
            }
            if (! Schema::hasColumn('ad_reports', 'action_taken')) {
                $table->string('action_taken', 40)->default('none')->after('status');
            }
            if (! Schema::hasColumn('ad_reports', 'resolution_note')) {
                $table->text('resolution_note')->nullable()->after('admin_notes');
            }
        });

        DB::statement('UPDATE ad_reports SET reported_user_id = (SELECT user_id FROM ads WHERE ads.id = ad_reports.ad_id) WHERE reported_user_id IS NULL');

        Schema::create('ad_report_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ad_report_id')->constrained('ad_reports')->cascadeOnDelete();
            $table->foreignId('admin_user_id')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->text('note');
            $table->boolean('is_internal')->default(true);
            $table->timestamps();

            $table->index(['ad_report_id', 'created_at'], 'idx_arn_report_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_report_notes');

        Schema::table('ad_reports', function (Blueprint $table): void {
            if (Schema::hasColumn('ad_reports', 'resolution_note')) {
                $table->dropColumn('resolution_note');
            }
            if (Schema::hasColumn('ad_reports', 'action_taken')) {
                $table->dropColumn('action_taken');
            }
            if (Schema::hasColumn('ad_reports', 'reported_user_id')) {
                $table->dropIndex('idx_ar_reported_user');
                $table->dropConstrainedForeignId('reported_user_id');
            }
        });

        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'ban_reason')) {
                $table->dropColumn('ban_reason');
            }
            if (Schema::hasColumn('users', 'banned_at')) {
                $table->dropColumn('banned_at');
            }
            if (Schema::hasColumn('users', 'is_banned')) {
                $table->dropIndex('idx_users_is_banned');
                $table->dropColumn('is_banned');
            }
        });
    }
};
