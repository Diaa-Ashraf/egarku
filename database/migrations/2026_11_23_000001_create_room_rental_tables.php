<?php

declare(strict_types=1);

use App\Enums\GenderPreference;
use App\Enums\RoomApplicationStatus;
use App\Enums\RoomType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_listings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ad_id')->unique()->constrained('ads')->cascadeOnDelete();
            $table->foreignId('host_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('room_type', 40)->default(RoomType::PrivateRoom->value);
            $table->unsignedTinyInteger('bed_count')->default(1);
            $table->boolean('bathroom_shared')->default(true);
            $table->string('gender_preference', 20)->default(GenderPreference::Any->value);
            $table->boolean('smoking_allowed')->default(false);
            $table->boolean('pets_allowed')->default(false);
            $table->boolean('guests_allowed')->default(true);
            $table->string('quiet_hours_after', 20)->nullable();
            $table->boolean('utilities_included')->default(true);
            $table->json('included_utilities')->nullable();
            $table->decimal('monthly_rent', 10, 2);
            $table->decimal('deposit_amount', 10, 2)->default(0);
            $table->unsignedTinyInteger('min_stay_months')->default(1);
            $table->unsignedTinyInteger('max_occupants')->default(1);
            $table->date('available_from')->nullable();
            $table->text('house_rules')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'room_type', 'gender_preference']);
            $table->index(['host_user_id', 'is_active']);
        });

        Schema::create('room_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_listing_id')->constrained('room_listings')->cascadeOnDelete();
            $table->foreignId('ad_id')->constrained('ads')->cascadeOnDelete();
            $table->foreignId('applicant_id')->constrained('users')->cascadeOnDelete();
            $table->date('move_in_date');
            $table->unsignedTinyInteger('stay_months')->default(1);
            $table->string('occupation', 120)->nullable();
            $table->decimal('monthly_income', 12, 2)->nullable();
            $table->boolean('smoker')->default(false);
            $table->boolean('has_pets')->default(false);
            $table->string('gender', 20)->nullable();
            $table->text('message')->nullable();
            $table->unsignedTinyInteger('compatibility_score')->default(0);
            $table->string('status', 30)->default(RoomApplicationStatus::Pending->value);
            $table->text('host_notes')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->foreignId('contract_id')->nullable()->constrained('rental_contracts')->nullOnDelete();
            $table->timestamps();

            $table->index(['room_listing_id', 'status']);
            $table->index(['applicant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_applications');
        Schema::dropIfExists('room_listings');
    }
};
