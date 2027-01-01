<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('use_key'); // anahtar silinse de raporda görünür
            $table->unsignedTinyInteger('problem')->nullable(); // AccountReport::PROBLEMS
            $table->unsignedTinyInteger('urgency')->default(2); // 1 = düşük, 2 = normal, 3 = yüksek
            $table->text('description');
            $table->string('contact')->nullable();
            $table->string('purchase_source')->nullable();
            $table->unsignedTinyInteger('status')->default(1); // 1 = yeni, 2 = inceleniyor, 3 = çözüldü
            $table->timestamps();
            $table->index(['store_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_reports');
    }
};
