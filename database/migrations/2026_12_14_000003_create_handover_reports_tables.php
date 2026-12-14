<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('handover_reports')) {
            Schema::create('handover_reports', function (Blueprint $table): void {
                $table->id();
                $table->string('report_number', 40)->unique();
                $table->string('share_token', 64)->unique();
                $table->foreignId('parent_report_id')->nullable()->constrained('handover_reports')->nullOnDelete();
                $table->foreignId('ad_id')->nullable()->constrained('ads')->nullOnDelete();
                $table->foreignId('creator_id')->constrained('users')->cascadeOnDelete();
                $table->string('creator_role', 20)->default('landlord');
                $table->foreignId('counterparty_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('counterparty_name', 150);
                $table->string('counterparty_phone', 30)->index();
                $table->string('property_title', 200);
                $table->string('property_address', 255)->nullable();
                $table->string('report_type', 20)->default('checkin')->index();
                $table->date('inspection_date');
                $table->unsignedSmallInteger('keys_count')->default(1);
                $table->json('meter_readings')->nullable();
                $table->json('room_checklist')->nullable();
                $table->text('general_notes')->nullable();
                $table->string('status', 30)->default('pending_counterparty')->index();
                $table->timestamp('creator_confirmed_at')->nullable();
                $table->timestamp('counterparty_confirmed_at')->nullable();
                $table->text('counterparty_notes')->nullable();
                $table->string('verification_hash', 64)->nullable();
                $table->timestamps();

                $table->index(['creator_id', 'created_at']);
                $table->index(['counterparty_id', 'created_at']);
                $table->index(['status', 'created_at']);
            });
        }

        if (! Schema::hasTable('handover_report_media')) {
            Schema::create('handover_report_media', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('handover_report_id')->constrained('handover_reports')->cascadeOnDelete();
                $table->string('media_type', 20)->index();
                $table->string('room_label', 100)->nullable();
                $table->string('file_path', 255);
                $table->string('mime_type', 100)->nullable();
                $table->unsignedBigInteger('file_size')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('handover_report_media');
        Schema::dropIfExists('handover_reports');
    }
};
