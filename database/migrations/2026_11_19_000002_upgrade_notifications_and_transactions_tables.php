<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table): void {
            $table->string('type', 64)->change();
        });

        Schema::table('transactions', function (Blueprint $table): void {
            $table->string('type', 50)->change();

            if (! Schema::hasColumn('transactions', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
            }

            if (! Schema::hasColumn('transactions', 'payable_type')) {
                $table->string('payable_type')->nullable()->after('featured_partner_id');
            }

            if (! Schema::hasColumn('transactions', 'payable_id')) {
                $table->unsignedBigInteger('payable_id')->nullable()->after('payable_type');
            }

            $table->index(['payable_type', 'payable_id'], 'idx_transactions_payable');
            $table->index(['user_id', 'status'], 'idx_transactions_user_status');
            $table->index(['type', 'status'], 'idx_transactions_type_status');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropIndex('idx_transactions_payable');
            $table->dropIndex('idx_transactions_user_status');
            $table->dropIndex('idx_transactions_type_status');

            if (Schema::hasColumn('transactions', 'user_id')) {
                $table->dropConstrainedForeignId('user_id');
            }

            $columnsToDrop = [];
            if (Schema::hasColumn('transactions', 'payable_type')) {
                $columnsToDrop[] = 'payable_type';
            }
            if (Schema::hasColumn('transactions', 'payable_id')) {
                $columnsToDrop[] = 'payable_id';
            }

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
