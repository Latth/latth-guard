<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('license_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('use_key')->unique();
            $table->boolean('is_reward')->default(false);
            $table->unsignedTinyInteger('status')->default(1); // 0 = kapalı
            $table->unsignedTinyInteger('max_accounts')->default(1);
            $table->unsignedInteger('end_date')->nullable(); // ilk kullanımdan sonraki gün sayısı, null = süresiz
            $table->unsignedInteger('refresh_get_time')->nullable(); // iki kod arası bekleme, saat
            $table->dateTime('first_use')->nullable();
            $table->string('last_ip', 45)->nullable();
            $table->timestamps();
            $table->index(['store_id', 'created_at']);
        });

        // Anahtara bağlı oyunlar; boş slotların oyununu müşteri seçer
        Schema::create('key_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('license_key_id')->constrained()->cascadeOnDelete();
            // Hesap silinse de slot kalır; satış geçmişi kaybolmaz
            $table->foreignId('account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('used_game')->nullable();
            $table->string('last_code', 20)->nullable();
            $table->dateTime('last_code_get')->nullable()->index();
            $table->dateTime('rockstar_last_used')->nullable();
            $table->timestamps();
            $table->unique(['license_key_id', 'account_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('key_slots');
        Schema::dropIfExists('license_keys');
    }
};
