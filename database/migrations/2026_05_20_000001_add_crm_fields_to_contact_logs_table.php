<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_logs', function (Blueprint $table): void {
            $table->string('lead_status', 30)->default('new')->after('wants_whatsapp_reply');
            $table->text('vendor_notes')->nullable()->after('lead_status');
            $table->timestamp('next_follow_up_at')->nullable()->after('vendor_notes');

            $table->index('lead_status', 'contact_logs_lead_status_index');
        });
    }

    public function down(): void
    {
        Schema::table('contact_logs', function (Blueprint $table): void {
            $table->dropIndex('contact_logs_lead_status_index');
            $table->dropColumn(['lead_status', 'vendor_notes', 'next_follow_up_at']);
        });
    }
};
