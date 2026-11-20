<?php

declare(strict_types=1);

use App\Enums\CreditTier;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_credit_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('score')->default(600);
            $table->string('tier', 20)->default(CreditTier::Silver->value);
            $table->unsignedInteger('on_time_payments_count')->default(0);
            $table->unsignedInteger('late_payments_count')->default(0);
            $table->unsignedInteger('completed_contracts_count')->default(0);
            $table->unsignedInteger('disputes_count')->default(0);
            $table->decimal('average_rating', 3, 2)->default(0);
            $table->unsignedInteger('reviews_count')->default(0);
            $table->unsignedTinyInteger('fee_discount_pct')->default(0);
            $table->boolean('deposit_installments_eligible')->default(false);
            $table->timestamp('last_calculated_at')->nullable();
            $table->timestamps();

            $table->index(['tier', 'score']);
        });

        Schema::create('credit_score_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('event_type', 50);
            $table->integer('delta');
            $table->unsignedSmallInteger('score_before');
            $table->unsignedSmallInteger('score_after');
            $table->string('reference_type', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('reason', 255);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'created_at']);
            $table->index(['reference_type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_score_events');
        Schema::dropIfExists('user_credit_profiles');
    }
};
