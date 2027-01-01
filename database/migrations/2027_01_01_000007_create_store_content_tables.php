<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sistem geneli duyurular
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('content');
            $table->boolean('public')->default(false);
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('store_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('content');
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('store_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('reviewer_name', 100);
            $table->unsignedTinyInteger('rating');
            $table->string('review_text', 500);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('predefined_events', function (Blueprint $table) {
            $table->id();
            $table->string('title')->unique();
            $table->text('description');
            $table->string('icon')->default('fa-solid fa-gift');
            $table->string('color')->default('emerald');
            $table->unsignedInteger('reward_threshold')->nullable(); // kaç oyunda bir hediye anahtar
            $table->timestamps();
        });

        Schema::create('store_predefined_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('predefined_event_id')->constrained()->cascadeOnDelete();
            $table->boolean('enabled')->default(false);
            $table->timestamps();
            $table->unique(['store_id', 'predefined_event_id']);
        });

        Schema::create('customer_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('predefined_event_id')->constrained()->cascadeOnDelete();
            // Hediye anahtar silinse de ödül alınmış sayılır
            $table->foreignId('reward_key_id')->nullable()->constrained('license_keys')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_rewards');
        Schema::dropIfExists('store_predefined_events');
        Schema::dropIfExists('predefined_events');
        Schema::dropIfExists('store_reviews');
        Schema::dropIfExists('store_events');
        Schema::dropIfExists('notifications');
    }
};
