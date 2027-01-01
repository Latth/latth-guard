<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->string('platform_name')->nullable();
            $table->string('steam_app_id')->nullable();
            $table->string('custom_cover_url', 500)->nullable();
            $table->string('username');
            $table->text('steam_password')->nullable(); // şifreli
            $table->string('otp_type', 10)->default('none'); // email / totp / none
            $table->string('email')->nullable();
            $table->text('password')->nullable(); // e-posta şifresi, şifreli
            $table->boolean('has_rockstar')->default(false);
            $table->text('rockstar_secret')->nullable(); // şifreli
            $table->boolean('show_for_all')->default(false);
            $table->string('min_tier', 20)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('editable')->default(true);
            $table->timestamps();
        });

        // Bayinin satabileceği üst mağaza hesapları
        Schema::create('store_account_access', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->boolean('enabled')->default(false);
            $table->unsignedInteger('max_keys')->nullable(); // null = sınırsız
            $table->timestamps();
            $table->unique(['store_id', 'account_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_account_access');
        Schema::dropIfExists('accounts');
    }
};
