<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            // Bayi ise üst mağaza; üst mağaza silinirse bayi bağımsız mağazaya döner
            $table->foreignId('parent_store_id')->nullable()->constrained('stores')->nullOnDelete();
            $table->string('store_name');
            $table->string('slug')->unique();
            $table->string('custom_domain')->nullable()->unique();
            $table->string('img_url')->nullable();
            $table->string('admin_email')->unique();
            $table->boolean('superadmin')->default(false);
            // Kapalıysa mağaza panele giremez; verdiği anahtarlar çalışmaya devam eder
            $table->boolean('global_access')->default(true);
            $table->unsignedInteger('max_generate')->nullable(); // üretebileceği toplam anahtar, null = sınırsız
            $table->unsignedInteger('generated_count')->default(0); // anahtar silinse de azalmaz
            // Tek kullanımlık bayi davet kodu
            $table->string('ref_code', 12)->nullable()->unique();
            $table->string('tier', 20)->default('bronze'); // bronze / silver / gold
            $table->timestamps();
        });

        Schema::create('platforms', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->string('description')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('dealer_applications', function (Blueprint $table) {
            $table->id();
            $table->string('ref_code', 12);
            $table->foreignId('invited_by_store_id')->constrained('stores')->cascadeOnDelete();
            $table->string('store_name');
            $table->string('admin_email');
            $table->text('message')->nullable();
            $table->string('status', 20)->default('pending'); // pending / approved / rejected
            $table->foreignId('approved_store_id')->nullable()->constrained('stores')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dealer_applications');
        Schema::dropIfExists('platforms');
        Schema::dropIfExists('stores');
    }
};
