<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('ads', 'virtual_tour_url')) {
            Schema::table('ads', function (Blueprint $table): void {
                $table->string('virtual_tour_url', 500)->nullable()->after('address');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ads', 'virtual_tour_url')) {
            Schema::table('ads', function (Blueprint $table): void {
                $table->dropColumn('virtual_tour_url');
            });
        }
    }
};
