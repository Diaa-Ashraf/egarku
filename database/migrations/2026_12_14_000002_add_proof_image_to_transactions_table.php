<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('transactions', 'proof_image')) {
            Schema::table('transactions', function (Blueprint $table): void {
                $table->string('proof_image', 255)->nullable()->after('reference');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('transactions', 'proof_image')) {
            Schema::table('transactions', function (Blueprint $table): void {
                $table->dropColumn('proof_image');
            });
        }
    }
};
