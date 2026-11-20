<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feature_flags', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('name_ar', 150);
            $table->text('description_ar')->nullable();
            $table->unsignedTinyInteger('phase')->default(2);
            $table->string('status', 20)->default('off');
            $table->json('allowed_city_ids')->nullable();
            $table->json('allowed_area_ids')->nullable();
            $table->json('config')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'phase']);
        });

        Schema::create('feature_waitlists', function (Blueprint $table): void {
            $table->id();
            $table->string('feature_key', 64);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('phone', 25);
            $table->string('email', 150)->nullable();
            $table->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $table->string('role_type', 20)->default('landlord');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['feature_key', 'created_at']);
            $table->index(['feature_key', 'phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feature_waitlists');
        Schema::dropIfExists('feature_flags');
    }
};
