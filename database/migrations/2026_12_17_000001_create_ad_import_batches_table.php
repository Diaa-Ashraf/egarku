<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_import_batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('uploaded_by_admin_id')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->string('source_type', 20)->default('csv');
            $table->string('original_filename')->nullable();
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('valid_rows')->default(0);
            $table->unsignedInteger('imported_rows')->default(0);
            $table->unsignedInteger('failed_rows')->default(0);
            $table->string('status', 32)->default('committed')->index();
            $table->json('errors_summary')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at'], 'idx_aib_user_created');
        });

        Schema::table('ads', function (Blueprint $table): void {
            if (! Schema::hasColumn('ads', 'import_batch_id')) {
                $table->foreignId('import_batch_id')
                    ->nullable()
                    ->after('vendor_profile_id')
                    ->constrained('ad_import_batches')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('ads', function (Blueprint $table): void {
            if (Schema::hasColumn('ads', 'import_batch_id')) {
                $table->dropConstrainedForeignId('import_batch_id');
            }
        });

        Schema::dropIfExists('ad_import_batches');
    }
};
